#![cfg_attr(not(debug_assertions), windows_subsystem = "windows")]

use serde_json::Value;
use std::fs;
use std::net::{TcpListener, TcpStream};
use std::path::{Path, PathBuf};
use std::process::{Child, Command};
use std::sync::Mutex;
use std::thread;
use std::time::Duration;
use tauri::{AppHandle, Manager, RunEvent};

#[cfg(target_os = "windows")]
use std::os::windows::process::CommandExt;

#[cfg(target_os = "windows")]
const CREATE_NO_WINDOW: u32 = 0x08000000;

const GITHUB_RELEASES_API: &str = "https://api.github.com/repos/Dimassaputra5/BP/releases/latest";
const CURRENT_VERSION: &str = env!("CARGO_PKG_VERSION");

struct PhpServer(Mutex<Option<Child>>);

fn strip_verbatim(path: PathBuf) -> PathBuf {
    let s = path.to_string_lossy();
    if let Some(rest) = s.strip_prefix(r"\\?\UNC\") {
        PathBuf::from(format!(r"\\{rest}"))
    } else if let Some(rest) = s.strip_prefix(r"\\?\") {
        PathBuf::from(rest)
    } else {
        path
    }
}

fn find_free_port() -> u16 {
    TcpListener::bind("127.0.0.1:0")
        .expect("failed to bind local port")
        .local_addr()
        .expect("failed to read local addr")
        .port()
}

fn copy_dir_missing(src: &Path, dst: &Path) -> std::io::Result<()> {
    fs::create_dir_all(dst)?;
    for entry in fs::read_dir(src)? {
        let entry = entry?;
        let target = dst.join(entry.file_name());
        if entry.file_type()?.is_dir() {
            copy_dir_missing(&entry.path(), &target)?;
        } else if !target.exists() {
            fs::copy(entry.path(), target)?;
        }
    }
    Ok(())
}

fn prepare_writable_runtime(src_dir: &Path, app_data_dir: &Path) -> std::io::Result<(PathBuf, PathBuf)> {
    let runtime_dir = app_data_dir.join("runtime");
    let db_file = runtime_dir.join("database.sqlite");
    let storage_dir = runtime_dir.join("storage");

    fs::create_dir_all(&runtime_dir)?;
    if !db_file.exists() {
        let seed_db = src_dir.join("database").join("database.sqlite");
        if seed_db.exists() {
            fs::copy(seed_db, &db_file)?;
        } else {
            fs::write(&db_file, b"")?;
        }
    }

    let seed_storage = src_dir.join("storage");
    if seed_storage.exists() {
        copy_dir_missing(&seed_storage, &storage_dir)?;
    }

    Ok((db_file, storage_dir))
}

fn wait_for_tcp(port: u16, retries: usize) -> bool {
    for _ in 0..retries {
        if TcpStream::connect(("127.0.0.1", port)).is_ok() {
            return true;
        }
        thread::sleep(Duration::from_millis(200));
    }
    false
}

fn parse_semver(version: &str) -> Option<(u64, u64, u64)> {
    let clean = version.trim().trim_start_matches('v').split('-').next()?;
    let mut parts = clean.split('.');
    let major = parts.next()?.parse().ok()?;
    let minor = parts.next()?.parse().ok()?;
    let patch = parts.next()?.parse().ok()?;
    Some((major, minor, patch))
}

fn stop_php_server(app_handle: &AppHandle) {
    if let Ok(mut guard) = app_handle.state::<PhpServer>().0.lock() {
        if let Some(mut child) = guard.take() {
            let _ = child.kill();
        }
    }
}

#[cfg(target_os = "windows")]
fn check_and_install_update(app_handle: AppHandle) {
    // Wait briefly so main UI loads first; silently no-op when offline.
    thread::sleep(Duration::from_secs(4));

    let mut curl = Command::new("curl.exe");
    curl.args([
        "-fsSL",
        "--max-time",
        "6",
        "-H",
        "User-Agent: SCMS-FST-Desktop",
        "-H",
        "Accept: application/vnd.github+json",
        GITHUB_RELEASES_API,
    ])
    .creation_flags(CREATE_NO_WINDOW);

    let output = match curl.output() {
        Ok(out) if out.status.success() => out,
        _ => return,
    };

    let json: Value = match serde_json::from_slice(&output.stdout) {
        Ok(v) => v,
        Err(_) => return,
    };

    let latest_tag = match json.get("tag_name").and_then(Value::as_str) {
        Some(t) => t,
        None => return,
    };

    let (Some(remote_ver), Some(local_ver)) = (parse_semver(latest_tag), parse_semver(CURRENT_VERSION)) else {
        return;
    };

    if remote_ver <= local_ver {
        return;
    }

    let download_url = json
        .get("assets")
        .and_then(Value::as_array)
        .and_then(|assets| {
            assets.iter().find_map(|asset| {
                let name = asset.get("name")?.as_str()?;
                if name.ends_with(".exe") {
                    asset.get("browser_download_url")?.as_str().map(String::from)
                } else {
                    None
                }
            })
        });

    let Some(download_url) = download_url else {
        return;
    };

    let installer_path = std::env::temp_dir().join(format!("SCMS-FST-Update-{}.exe", latest_tag.trim_start_matches('v')));

    let mut dl = Command::new("curl.exe");
    dl.args([
        "-fsSL",
        "--max-time",
        "120",
        "-o",
        &installer_path.to_string_lossy(),
        &download_url,
    ])
    .creation_flags(CREATE_NO_WINDOW);

    if !matches!(dl.status(), Ok(s) if s.success()) || !installer_path.exists() {
        return;
    }

    // Confirm with user before closing app and launching the downloaded installer.
    let ps_prompt = format!(
        "Add-Type -AssemblyName PresentationFramework; \
         $r = [System.Windows.MessageBox]::Show(\
         'Versi terbaru {} tersedia (saat ini v{}). Install pembaruan sekarang?', \
         'SCMS FST Auto-Update', \
         [System.Windows.MessageBoxButton]::YesNo, \
         [System.Windows.MessageBoxImage]::Information); \
         if ($r -eq [System.Windows.MessageBoxResult]::Yes) {{ exit 0 }} else {{ exit 1 }}",
        latest_tag, CURRENT_VERSION
    );

    let confirm = Command::new("powershell.exe")
        .args(["-NoProfile", "-WindowStyle", "Hidden", "-Command", &ps_prompt])
        .creation_flags(CREATE_NO_WINDOW)
        .status();

    if matches!(confirm, Ok(s) if s.success()) {
        stop_php_server(&app_handle);
        let _ = Command::new(&installer_path).spawn();
        app_handle.exit(0);
    }
}

#[cfg(not(target_os = "windows"))]
fn check_and_install_update(_app_handle: AppHandle) {}

fn main() {
    let app = tauri::Builder::default()
        .manage(PhpServer(Mutex::new(None)))
        .setup(|app| {
            let resource_dir = strip_verbatim(app.path().resource_dir()?.join("resources"));
            let php_dir = resource_dir.join("php");
            let src_dir = resource_dir.join("src");
            let app_data_dir = strip_verbatim(app.path().app_data_dir()?);

            let (db_file, storage_dir) = prepare_writable_runtime(&src_dir, &app_data_dir)?;
            let port = find_free_port();
            let addr = format!("127.0.0.1:{port}");
            let url = format!("http://{addr}");

            let php_exe = php_dir.join("php.exe");
            let php_ini = php_dir.join("php.ini");
            let php_ext = php_dir.join("ext");
            let public_dir = src_dir.join("public");

            let mut cmd = Command::new(&php_exe);
            cmd.current_dir(&src_dir)
                .arg("-c")
                .arg(&php_ini)
                .arg("-d")
                .arg(format!("extension_dir={}", php_ext.display()))
                .arg("-S")
                .arg(&addr)
                .arg("-t")
                .arg(&public_dir)
                .env("APP_URL", &url)
                .env("DB_CONNECTION", "sqlite")
                .env("DB_DATABASE", &db_file)
                .env("SESSION_DRIVER", "file")
                .env("CACHE_STORE", "file")
                .env("MAIL_MAILER", "log")
                .env("LARAVEL_STORAGE_PATH", &storage_dir);

            #[cfg(target_os = "windows")]
            cmd.creation_flags(CREATE_NO_WINDOW);

            let child = cmd.spawn()?;
            *app.state::<PhpServer>().0.lock().unwrap() = Some(child);

            let nav_handle = app.handle().clone();
            thread::spawn(move || {
                if wait_for_tcp(port, 75) {
                    if let Some(window) = nav_handle.get_webview_window("main") {
                        if let Ok(parsed) = url.parse() {
                            let _ = window.navigate(parsed);
                        }
                    }
                }
            });

            let update_handle = app.handle().clone();
            thread::spawn(move || {
                check_and_install_update(update_handle);
            });

            Ok(())
        })
        .build(tauri::generate_context!())
        .expect("error while building SCMS FST desktop app");

    app.run(|app_handle, event| {
        if let RunEvent::Exit = event {
            stop_php_server(app_handle);
        }
    });
}
