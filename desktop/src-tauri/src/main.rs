#![cfg_attr(not(debug_assertions), windows_subsystem = "windows")]

use serde_json::Value;
use std::fs::{self, OpenOptions};
use std::io::Write;
use std::net::{TcpListener, TcpStream};
use std::path::{Path, PathBuf};
use std::process::{Child, Command, Stdio};
use std::sync::Mutex;
use std::thread;
use std::time::Duration;
use tauri::{AppHandle, Manager, RunEvent};

#[cfg(target_os = "windows")]
use std::os::windows::process::CommandExt;

#[cfg(target_os = "windows")]
const CREATE_NO_WINDOW: u32 = 0x08000000;

const GITHUB_RELEASES_API: &str = "https://api.github.com/repos/Dimassaputra5/BP/releases/latest";
const RELEASE_DOWNLOAD_PREFIX: &str = "https://github.com/Dimassaputra5/BP/releases/download/";
const INSTALLER_ASSET_NAME: &str = "SCMS-FST-Windows-Setup.exe";
const CHECKSUM_ASSET_NAME: &str = "SHA256SUMS.txt";
const CURRENT_VERSION: &str = env!("CARGO_PKG_VERSION");

struct PhpServer(Mutex<Option<Child>>);

struct RuntimePaths {
    runtime_dir: PathBuf,
    db_file: PathBuf,
    storage_dir: PathBuf,
    log_file: PathBuf,
    app_key: String,
    db_existed_before: bool,
}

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

fn ensure_app_key(php_exe: &Path, runtime_dir: &Path) -> std::io::Result<String> {
    let key_file = runtime_dir.join(".app_key");
    if let Ok(existing) = fs::read_to_string(&key_file) {
        let trimmed = existing.trim();
        if trimmed.starts_with("base64:") && trimmed.len() >= 40 {
            return Ok(trimmed.to_string());
        }
    }

    let mut cmd = Command::new(php_exe);
    cmd.args(["-r", "echo 'base64:'.base64_encode(random_bytes(32));"]);
    #[cfg(target_os = "windows")]
    cmd.creation_flags(CREATE_NO_WINDOW);

    if let Ok(out) = cmd.output() {
        if out.status.success() {
            let generated = String::from_utf8_lossy(&out.stdout).trim().to_string();
            if generated.starts_with("base64:") && generated.len() >= 40 {
                fs::write(&key_file, &generated)?;
                return Ok(generated);
            }
        }
    }

    Err(std::io::Error::new(
        std::io::ErrorKind::Other,
        "failed to generate unique APP_KEY via embedded php.exe",
    ))
}

fn prepare_writable_runtime(
    php_exe: &Path,
    src_dir: &Path,
    app_data_dir: &Path,
) -> std::io::Result<RuntimePaths> {
    let runtime_dir = app_data_dir.join("runtime");
    let db_file = runtime_dir.join("database.sqlite");
    let storage_dir = runtime_dir.join("storage");
    let log_file = runtime_dir.join("php-server.log");

    fs::create_dir_all(&runtime_dir)?;

    // Explicitly create all required Laravel writable storage directories.
    for rel in [
        "framework/sessions",
        "framework/views",
        "framework/cache/data",
        "logs",
        "app/public",
        "app/private",
    ] {
        fs::create_dir_all(storage_dir.join(rel))?;
    }

    let db_existed_before = db_file.exists();
    if !db_existed_before {
        let seed_db = src_dir.join("database").join("database.sqlite");
        if seed_db.exists() {
            fs::copy(seed_db, &db_file)?;
        } else {
            fs::write(&db_file, b"")?;
        }
        let _ = fs::write(runtime_dir.join(".schema_version"), CURRENT_VERSION);
    }

    let seed_storage = src_dir.join("storage");
    if seed_storage.exists() {
        copy_dir_missing(&seed_storage, &storage_dir)?;
    }

    let app_key = ensure_app_key(php_exe, &runtime_dir)?;

    Ok(RuntimePaths {
        runtime_dir,
        db_file,
        storage_dir,
        log_file,
        app_key,
        db_existed_before,
    })
}

fn run_pending_migrations(
    php_exe: &Path,
    php_ini: &Path,
    php_ext: &Path,
    src_dir: &Path,
    rt: &RuntimePaths,
) {
    if !rt.db_existed_before {
        return;
    }

    let version_file = rt.runtime_dir.join(".schema_version");
    let recorded = fs::read_to_string(&version_file).unwrap_or_default();
    if recorded.trim() == CURRENT_VERSION {
        return;
    }

    // Back up existing SQLite DB before migrating on version upgrade.
    let _ = fs::copy(&rt.db_file, rt.runtime_dir.join("database.sqlite.bak"));

    let mut cmd = Command::new(php_exe);
    cmd.current_dir(src_dir)
        .arg("-c")
        .arg(php_ini)
        .arg("-d")
        .arg(format!("extension_dir={}", php_ext.display()))
        .args(["artisan", "migrate", "--force"])
        .env("APP_KEY", &rt.app_key)
        .env("DB_CONNECTION", "sqlite")
        .env("DB_DATABASE", &rt.db_file)
        .env("SESSION_DRIVER", "file")
        .env("CACHE_STORE", "file")
        .env("MAIL_MAILER", "log")
        .env("LARAVEL_STORAGE_PATH", &rt.storage_dir);

    #[cfg(target_os = "windows")]
    cmd.creation_flags(CREATE_NO_WINDOW);

    if let Ok(output) = cmd.output() {
        if let Ok(mut log) = OpenOptions::new().create(true).append(true).open(&rt.log_file) {
            let _ = writeln!(log, "=== migrate ({CURRENT_VERSION}) status={} ===", output.status);
            let _ = log.write_all(&output.stdout);
            let _ = log.write_all(&output.stderr);
        }
        if output.status.success() {
            // Seed demo data automatically if users table is empty (e.g. upgrading from an unseeded DB).
            let mut seed_cmd = Command::new(php_exe);
            seed_cmd
                .current_dir(src_dir)
                .arg("-c")
                .arg(php_ini)
                .arg("-d")
                .arg(format!("extension_dir={}", php_ext.display()))
                .arg("-r")
                .arg(
                    "require 'vendor/autoload.php'; $app = require 'bootstrap/app.php'; \
                     $app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); \
                     if (App\\Models\\User::count() === 0) { \
                         Illuminate\\Support\\Facades\\Artisan::call('db:seed', ['--force' => true]); \
                     }",
                )
                .env("APP_KEY", &rt.app_key)
                .env("DB_CONNECTION", "sqlite")
                .env("DB_DATABASE", &rt.db_file)
                .env("SESSION_DRIVER", "file")
                .env("CACHE_STORE", "file")
                .env("MAIL_MAILER", "log")
                .env("LARAVEL_STORAGE_PATH", &rt.storage_dir)
                .env("SCMS_APP_VERSION", CURRENT_VERSION)
                .env("SCMS_DESKTOP_MODE", "1");

            #[cfg(target_os = "windows")]
            seed_cmd.creation_flags(CREATE_NO_WINDOW);

            let _ = seed_cmd.output();
            let _ = fs::write(&version_file, CURRENT_VERSION);
        }
    }
}

fn wait_for_tcp_or_exit(port: u16, app_handle: &AppHandle, retries: usize) -> Result<(), String> {
    for _ in 0..retries {
        if TcpStream::connect(("127.0.0.1", port)).is_ok() {
            return Ok(());
        }

        if let Ok(mut guard) = app_handle.state::<PhpServer>().0.lock() {
            if let Some(child) = guard.as_mut() {
                if let Ok(Some(status)) = child.try_wait() {
                    return Err(format!("Server PHP berhenti lebih awal (exit: {status})."));
                }
            }
        }

        thread::sleep(Duration::from_millis(200));
    }

    Err("Server lokal tidak merespons dalam 15 detik.".to_string())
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
            let _ = child.wait();
        }
    }
}

#[cfg(target_os = "windows")]
fn verify_file_sha256(file_path: &Path, expected_hex: &str) -> bool {
    let mut cmd = Command::new("certutil.exe");
    cmd.args(["-hashfile", &file_path.to_string_lossy(), "SHA256"])
        .creation_flags(CREATE_NO_WINDOW);

    let Ok(out) = cmd.output() else {
        return false;
    };
    if !out.status.success() {
        return false;
    }

    let stdout = String::from_utf8_lossy(&out.stdout);
    let expected = expected_hex.trim().to_ascii_lowercase();
    stdout.lines().any(|line| {
        let candidate: String = line.chars().filter(|c| !c.is_whitespace()).collect();
        candidate.len() == 64 && candidate.eq_ignore_ascii_case(&expected)
    })
}

#[cfg(target_os = "windows")]
fn parse_sha256_for_asset(sums_text: &str, asset_name: &str) -> Option<String> {
    for line in sums_text.lines() {
        let mut parts = line.split_whitespace();
        let hash = parts.next()?;
        let name = parts.next()?.trim_start_matches('*');
        if name.eq_ignore_ascii_case(asset_name)
            && hash.len() == 64
            && hash.chars().all(|c| c.is_ascii_hexdigit())
        {
            return Some(hash.to_ascii_lowercase());
        }
    }
    None
}

#[cfg(target_os = "windows")]
fn check_and_install_update(app_handle: AppHandle, storage_dir: PathBuf) {
    // Wait briefly so main UI loads first; silently no-op when offline.
    thread::sleep(Duration::from_secs(4));

    let settings_path = storage_dir.join("app").join("app_settings.json");
    if let Ok(raw) = fs::read_to_string(&settings_path) {
        if let Ok(cfg) = serde_json::from_str::<Value>(&raw) {
            if cfg.get("auto_check_updates").and_then(Value::as_bool) == Some(false) {
                return;
            }
        }
    }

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

    // Use strictly formatted integer SemVer strings (never raw remote tag text).
    let safe_remote = format!("{}.{}.{}", remote_ver.0, remote_ver.1, remote_ver.2);
    let safe_local = format!("{}.{}.{}", local_ver.0, local_ver.1, local_ver.2);

    let assets = match json.get("assets").and_then(Value::as_array) {
        Some(a) => a,
        None => return,
    };

    let download_url = assets.iter().find_map(|asset| {
        let name = asset.get("name")?.as_str()?;
        let url = asset.get("browser_download_url")?.as_str()?;
        if name == INSTALLER_ASSET_NAME && url.starts_with(RELEASE_DOWNLOAD_PREFIX) {
            Some(url.to_string())
        } else {
            None
        }
    });

    let Some(download_url) = download_url else {
        return;
    };

    let checksum_url = assets.iter().find_map(|asset| {
        let name = asset.get("name")?.as_str()?;
        let url = asset.get("browser_download_url")?.as_str()?;
        if name == CHECKSUM_ASSET_NAME && url.starts_with(RELEASE_DOWNLOAD_PREFIX) {
            Some(url.to_string())
        } else {
            None
        }
    });

    let installer_path = std::env::temp_dir().join(format!("SCMS-FST-Update-{safe_remote}.exe"));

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

    // Verify SHA-256 checksum when SHA256SUMS.txt is published on the release.
    if let Some(sums_url) = checksum_url {
        let mut sums_cmd = Command::new("curl.exe");
        sums_cmd
            .args(["-fsSL", "--max-time", "15", &sums_url])
            .creation_flags(CREATE_NO_WINDOW);

        let verified = match sums_cmd.output() {
            Ok(out) if out.status.success() => {
                let text = String::from_utf8_lossy(&out.stdout);
                parse_sha256_for_asset(&text, INSTALLER_ASSET_NAME)
                    .map(|expected| verify_file_sha256(&installer_path, &expected))
                    .unwrap_or(false)
            }
            _ => false,
        };

        if !verified {
            let _ = fs::remove_file(&installer_path);
            return;
        }
    }

    // Confirm with user before closing app and launching the downloaded installer.
    let ps_prompt = format!(
        "Add-Type -AssemblyName PresentationFramework; \
         $r = [System.Windows.MessageBox]::Show(\
         'Versi terbaru v{safe_remote} tersedia (saat ini v{safe_local}). Install pembaruan sekarang?', \
         'SCMS FST Auto-Update', \
         [System.Windows.MessageBoxButton]::YesNo, \
         [System.Windows.MessageBoxImage]::Information); \
         if ($r -eq [System.Windows.MessageBoxResult]::Yes) {{ exit 0 }} else {{ exit 1 }}"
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
fn check_and_install_update(_app_handle: AppHandle, _storage_dir: PathBuf) {}

fn main() {
    let app = tauri::Builder::default()
        .manage(PhpServer(Mutex::new(None)))
        .setup(|app| {
            let resource_dir = strip_verbatim(app.path().resource_dir()?.join("resources"));
            let php_dir = resource_dir.join("php");
            let src_dir = resource_dir.join("src");
            let app_data_dir = strip_verbatim(app.path().app_data_dir()?);

            let php_exe = php_dir.join("php.exe");
            let php_ini = php_dir.join("php.ini");
            let php_ext = php_dir.join("ext");
            let public_dir = src_dir.join("public");
            let router_php = public_dir.join("router.php");

            let rt = prepare_writable_runtime(&php_exe, &src_dir, &app_data_dir)?;
            run_pending_migrations(&php_exe, &php_ini, &php_ext, &src_dir, &rt);

            let port = find_free_port();
            let addr = format!("127.0.0.1:{port}");
            let url = format!("http://{addr}");

            let stdout_log = OpenOptions::new().create(true).append(true).open(&rt.log_file)?;
            let stderr_log = stdout_log.try_clone()?;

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
                .arg(&router_php)
                .stdout(Stdio::from(stdout_log))
                .stderr(Stdio::from(stderr_log))
                .env("APP_URL", &url)
                .env("APP_KEY", &rt.app_key)
                .env("DB_CONNECTION", "sqlite")
                .env("DB_DATABASE", &rt.db_file)
                .env("SESSION_DRIVER", "file")
                .env("CACHE_STORE", "file")
                .env("MAIL_MAILER", "log")
                .env("LARAVEL_STORAGE_PATH", &rt.storage_dir)
                .env("SCMS_APP_VERSION", CURRENT_VERSION)
                .env("SCMS_DESKTOP_MODE", "1");

            #[cfg(target_os = "windows")]
            cmd.creation_flags(CREATE_NO_WINDOW);

            let child = cmd.spawn()?;
            *app.state::<PhpServer>().0.lock().unwrap() = Some(child);

            let nav_handle = app.handle().clone();
            let log_path_display = rt.log_file.display().to_string();
            let rem_php = php_exe.clone();
            let rem_ini = php_ini.clone();
            let rem_ext = php_ext.clone();
            let rem_src = src_dir.clone();
            let rem_key = rt.app_key.clone();
            let rem_db = rt.db_file.clone();
            let rem_storage = rt.storage_dir.clone();
            thread::spawn(move || {
                match wait_for_tcp_or_exit(port, &nav_handle, 75) {
                    Ok(()) => {
                        if let Some(window) = nav_handle.get_webview_window("main") {
                            if let Ok(parsed) = url.parse() {
                                let _ = window.navigate(parsed);
                            }
                        }
                        // Run H-1 event reminders once in background after local server is ready.
                        thread::spawn(move || {
                            let mut rem_cmd = Command::new(&rem_php);
                            rem_cmd
                                .current_dir(&rem_src)
                                .arg("-c")
                                .arg(&rem_ini)
                                .arg("-d")
                                .arg(format!("extension_dir={}", rem_ext.display()))
                                .args(["artisan", "scms:send-reminders"])
                                .env("APP_KEY", &rem_key)
                                .env("DB_CONNECTION", "sqlite")
                                .env("DB_DATABASE", &rem_db)
                                .env("SESSION_DRIVER", "file")
                                .env("CACHE_STORE", "file")
                                .env("MAIL_MAILER", "log")
                                .env("LARAVEL_STORAGE_PATH", &rem_storage);
                            #[cfg(target_os = "windows")]
                            rem_cmd.creation_flags(CREATE_NO_WINDOW);
                            let _ = rem_cmd.output();
                        });
                    }
                    Err(err_msg) => {
                        if let Some(window) = nav_handle.get_webview_window("main") {
                            let detail = format!("{err_msg}\nLog server: {log_path_display}");
                            if let Ok(encoded) = serde_json::to_string(&detail) {
                                let script = format!(
                                    "document.body.innerHTML = '<div style=\"font-family:system-ui,sans-serif;max-width:520px;margin:48px auto;padding:24px;background:#fff;border-radius:12px;color:#1e293b\"><h2 style=\"color:#be123c;margin-top:0\">Gagal Menjalankan Server Lokal</h2><pre style=\"white-space:pre-wrap;font-size:13px;background:#f8fafc;padding:12px;border-radius:8px;border:1px solid #e2e8f0\"></pre></div>'; document.querySelector('pre').textContent = {encoded};"
                                );
                                let _ = window.eval(&script);
                            }
                        }
                    }
                }
            });

            let update_handle = app.handle().clone();
            let update_storage = rt.storage_dir.clone();
            thread::spawn(move || {
                check_and_install_update(update_handle, update_storage);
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
