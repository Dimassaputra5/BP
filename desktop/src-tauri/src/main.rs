#![cfg_attr(not(debug_assertions), windows_subsystem = "windows")]

use std::fs;
use std::net::{TcpListener, TcpStream};
use std::path::{Path, PathBuf};
use std::process::{Child, Command};
use std::sync::Mutex;
use std::thread;
use std::time::Duration;
use tauri::{Manager, RunEvent};

#[cfg(target_os = "windows")]
use std::os::windows::process::CommandExt;

#[cfg(target_os = "windows")]
const CREATE_NO_WINDOW: u32 = 0x08000000;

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

            let handle = app.handle().clone();
            thread::spawn(move || {
                if wait_for_tcp(port, 75) {
                    if let Some(window) = handle.get_webview_window("main") {
                        if let Ok(parsed) = url.parse() {
                            let _ = window.navigate(parsed);
                        }
                    }
                }
            });

            Ok(())
        })
        .build(tauri::generate_context!())
        .expect("error while building SCMS FST desktop app");

    app.run(|app_handle, event| {
        if let RunEvent::Exit = event {
            if let Ok(mut guard) = app_handle.state::<PhpServer>().0.lock() {
                if let Some(mut child) = guard.take() {
                    let _ = child.kill();
                }
            }
        }
    });
}
