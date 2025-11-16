#!/usr/bin/env node

/**
 * Servidor local de desarrollo
 * Sirve archivos locales pero hace peticiones al servidor de producción
 */

const http = require('http');
const fs = require('fs');
const path = require('path');
const url = require('url');

const PORT = 3000;
const SERVER_URL = 'https://www.ddecochabamba.gob.bo';

const mimeTypes = {
    '.html': 'text/html',
    '.js': 'text/javascript',
    '.css': 'text/css',
    '.json': 'application/json',
    '.png': 'image/png',
    '.jpg': 'image/jpg',
    '.jpeg': 'image/jpeg',
    '.gif': 'image/gif',
    '.svg': 'image/svg+xml',
    '.ico': 'image/x-icon',
    '.webp': 'image/webp',
    '.pdf': 'application/pdf'
};

const server = http.createServer((req, res) => {
    console.log(`📥 ${req.method} ${req.url}`);

    // Si es una petición al backend o uploads, hacer proxy
    if (req.url.startsWith('/web_dde/backend-php') || req.url.startsWith('/web_dde/uploads')) {
        const targetUrl = `${SERVER_URL}${req.url}`;
        console.log(`🔀 Proxy → ${targetUrl}`);
        
        // Hacer petición al servidor remoto
        const https = require('https');
        const options = {
            method: req.method,
            headers: req.headers
        };

        const proxyReq = https.request(targetUrl, options, (proxyRes) => {
            res.writeHead(proxyRes.statusCode, proxyRes.headers);
            proxyRes.pipe(res);
        });

        proxyReq.on('error', (error) => {
            console.error('❌ Error en proxy:', error.message);
            res.writeHead(500, { 'Content-Type': 'text/plain' });
            res.end('Error al conectar con el servidor');
        });

        req.pipe(proxyReq);
        return;
    }

    // Servir archivos locales
    let filePath = '.' + req.url;
    if (filePath === './') {
        filePath = './index.html';
    }

    // Remover /web_dde/ del path si existe
    filePath = filePath.replace('/web_dde/', '/');

    const extname = String(path.extname(filePath)).toLowerCase();
    const contentType = mimeTypes[extname] || 'application/octet-stream';

    fs.readFile(filePath, (error, content) => {
        if (error) {
            if (error.code === 'ENOENT') {
                console.log(`❌ 404: ${filePath}`);
                res.writeHead(404, { 'Content-Type': 'text/html' });
                res.end('<h1>404 - Archivo no encontrado</h1>', 'utf-8');
            } else {
                console.error('❌ Error del servidor:', error.code);
                res.writeHead(500);
                res.end(`Error del servidor: ${error.code}`, 'utf-8');
            }
        } else {
            console.log(`✅ 200: ${filePath}`);
            res.writeHead(200, { 
                'Content-Type': contentType,
                'Access-Control-Allow-Origin': '*'
            });
            res.end(content, 'utf-8');
        }
    });
});

server.listen(PORT, () => {
    console.log('╔════════════════════════════════════════════════════╗');
    console.log('║  🚀 Servidor Local de Desarrollo Iniciado         ║');
    console.log('╠════════════════════════════════════════════════════╣');
    console.log(`║  📂 Archivos locales: http://localhost:${PORT}       ║`);
    console.log(`║  🌐 Backend remoto:   ${SERVER_URL}  ║`);
    console.log('╠════════════════════════════════════════════════════╣');
    console.log('║  Abre en tu navegador:                             ║');
    console.log(`║  http://localhost:${PORT}/index.html                  ║`);
    console.log('╠════════════════════════════════════════════════════╣');
    console.log('║  Presiona Ctrl+C para detener el servidor         ║');
    console.log('╚════════════════════════════════════════════════════╝');
    console.log('');
});
