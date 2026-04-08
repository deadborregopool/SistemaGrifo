const { app, BrowserWindow } = require('electron');
const path = require('path');
const { spawn } = require('child_process');

let mainWindow;
let phpServer;

// --- 1. CONFIGURACIÓN INTELIGENTE DEL MOTOR ---

// Detectamos si la app está empaquetada (exe instalado) o en desarrollo (tú programando)
const isPackaged = app.isPackaged;

let phpPath;
let artisanPath;

if (isPackaged) {
    // MODO CLIENTE (Producción):
    phpPath = path.join(process.resourcesPath, 'php', 'php.exe');
    artisanPath = path.join(process.resourcesPath, 'app', 'artisan'); 
} else {
    // MODO PROGRAMADOR (Desarrollo):
    phpPath = path.join(__dirname, 'php', 'php.exe');
    artisanPath = path.join(__dirname, 'artisan');
}

console.log('Usando PHP en:', phpPath);

function startLaravel() {
    // --- 2. ARRANCAR EL CEREBRO ---
    
    const laravelRoot = isPackaged ? path.join(process.resourcesPath, 'app') : __dirname;

    // 🚀 CAMBIO CLAVE AQUI: 
    // '--host=0.0.0.0' abre el servidor a toda tu red LAN/WiFi para futuras apps móviles.
    phpServer = spawn(phpPath, [artisanPath, 'serve', '--host=0.0.0.0', '--port=8100'], {
        cwd: laravelRoot 
    });

    phpServer.stdout.on('data', (data) => {
        console.log(`Laravel: ${data}`);
    });

    phpServer.stderr.on('data', (data) => {
        console.error(`Error Laravel: ${data}`);
    });
    
    phpServer.on('error', (err) => {
        console.error('Error al iniciar PHP:', err);
    });
}

function createWindow() {
    // Esperamos un poco a que Laravel arranque (3 segundos es prudente)
    setTimeout(() => {
        // --- 3. CREAR LA VENTANA ---
        mainWindow = new BrowserWindow({
            width: 1200,
            height: 800,
            title: "Sistema de Facturación",
            webPreferences: {
                nodeIntegration: true,
                contextIsolation: false 
            }
        });

        // 💡 NOTA IMPORTANTE: 
        // Aunque el servidor escucha a toda la red (0.0.0.0), 
        // la aplicación de escritorio sigue entrando por la "puerta interna" (127.0.0.1)
        mainWindow.loadURL('http://127.0.0.1:8100');

        mainWindow.on('closed', function () {
            mainWindow = null;
        });
    }, 3000); 
}

// --- CICLO DE VIDA DE LA APP ---

app.on('ready', () => {
    startLaravel(); 
    createWindow(); 
});

app.on('window-all-closed', () => {
    if (process.platform !== 'darwin') {
        killPhp();
        app.quit();
    }
});

app.on('will-quit', () => {
    killPhp();
});

// Función para matar a Laravel al salir
function killPhp() {
    if (phpServer) {
        phpServer.kill();
        phpServer = null;
    }
}