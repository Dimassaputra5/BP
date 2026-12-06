const { app, BrowserWindow, dialog } = require('electron');
const { spawn } = require('child_process');
const fs = require('fs');
const http = require('http');
const net = require('net');
const path = require('path');

let phpProcess = null;
let mainWindow = null;

function getResourceBase() {
    return app.isPackaged ? process.resourcesPath : path.join(__dirname, 'resources');
}

function findFreePort() {
    return new Promise((resolve, reject) => {
        const server = net.createServer();
        server.unref();
        server.on('error', reject);
        server.listen(0, '127.0.0.1', () => {
            const { port } = server.address();
            server.close(() => resolve(port));
        });
    });
}

function copyDirSync(src, dest) {
    fs.mkdirSync(dest, { recursive: true });
    for (const entry of fs.readdirSync(src, { withFileTypes: true })) {
        const srcPath = path.join(src, entry.name);
        const destPath = path.join(dest, entry.name);
        if (entry.isDirectory()) {
            copyDirSync(srcPath, destPath);
        } else if (!fs.existsSync(destPath)) {
            fs.copyFileSync(srcPath, destPath);
        }
    }
}

function prepareWritableData(srcDir) {
    const userDataDir = path.join(app.getPath('userData'), 'runtime');
    const dbFile = path.join(userDataDir, 'database.sqlite');
    const storageDir = path.join(userDataDir, 'storage');

    fs.mkdirSync(userDataDir, { recursive: true });
    if (!fs.existsSync(dbFile)) {
        const seedDb = path.join(srcDir, 'database', 'database.sqlite');
        if (fs.existsSync(seedDb)) {
            fs.copyFileSync(seedDb, dbFile);
        } else {
            fs.writeFileSync(dbFile, '');
        }
    }
    copyDirSync(path.join(srcDir, 'storage'), storageDir);

    return { dbFile, storageDir };
}

function waitForServer(url, retries = 60) {
    return new Promise((resolve, reject) => {
        const attempt = (left) => {
            http.get(url, () => resolve()).on('error', () => {
                if (left <= 0) return reject(new Error('PHP server failed to start in time.'));
                setTimeout(() => attempt(left - 1), 250);
            });
        };
        attempt(retries);
    });
}

async function startApp() {
    const base = getResourceBase();
    const phpDir = path.join(base, 'php');
    const srcDir = path.join(base, 'src');
    const phpExe = path.join(phpDir, 'php.exe');
    const phpIni = path.join(phpDir, 'php.ini');

    const { dbFile, storageDir } = prepareWritableData(srcDir);
    const port = await findFreePort();
    const url = `http://127.0.0.1:${port}`;

    phpProcess = spawn(
        phpExe,
        ['-c', phpIni, '-S', `127.0.0.1:${port}`, '-t', path.join(srcDir, 'public')],
        {
            cwd: srcDir,
            windowsHide: true,
            env: {
                ...process.env,
                APP_URL: url,
                DB_CONNECTION: 'sqlite',
                DB_DATABASE: dbFile,
                SESSION_DRIVER: 'file',
                CACHE_STORE: 'file',
                MAIL_MAILER: 'log',
                LARAVEL_STORAGE_PATH: storageDir,
            },
        }
    );

    await waitForServer(url);

    mainWindow = new BrowserWindow({
        width: 1280,
        height: 820,
        title: 'SCMS FST',
        autoHideMenuBar: true,
        webPreferences: {
            contextIsolation: true,
            nodeIntegration: false,
        },
    });

    await mainWindow.loadURL(url);
}

function stopPhp() {
    if (phpProcess && !phpProcess.killed) {
        phpProcess.kill();
        phpProcess = null;
    }
}

app.whenReady()
    .then(startApp)
    .catch((err) => {
        dialog.showErrorBox('SCMS FST Startup Error', err.message);
        stopPhp();
        app.quit();
    });

app.on('before-quit', stopPhp);
app.on('window-all-closed', () => {
    stopPhp();
    app.quit();
});
