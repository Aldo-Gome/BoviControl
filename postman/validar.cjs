// Ejecutar desde la raíz. No escribir credenciales, respuestas ni informes de Newman en disco.
const { spawn } = require('node:child_process');
const { randomUUID } = require('node:crypto');
const { createServer } = require('node:http');
const { createInterface } = require('node:readline');
const collection = require('./BoviControl.postman_collection.json');
const environment = require('./Testing.postman_environment.json');

async function validar() {
    const desktop = process.argv.includes('--postman');
    const bodega = process.argv.includes('--bodega');
    const bitacoras = process.argv.includes('--bitacoras');
    const leche = process.argv.includes('--leche');
    const facturacion = process.argv.includes('--facturacion');
    const semanal = process.argv.includes('--leche-semanal');
    collection.item = collection.item.filter(folder => {
        if (folder.name.endsWith('· Bodega e insumos')) return bodega;
        if (folder.name.endsWith('· Alimentación y sanidad')) return bitacoras;
        if (folder.name.endsWith('· Producción lechera')) return leche;
        if (folder.name.endsWith('· Facturación')) return facturacion;
        if (folder.name.endsWith('· Leche semanal')) return semanal;
        return !(bodega || bitacoras || leche || facturacion || semanal) || folder.name.startsWith('01 ·') || folder.name.endsWith('· Cierre de sesión');
    });
    const estados = leche || facturacion || semanal ? [200, 201, 401, 404, 409, 422]
        : (bodega || bitacoras ? [200, 201, 204, 401, 404, 409, 422] : [200, 201, 204, 401, 403, 404, 409, 422, 429]);
    const clave = desktop ? process.env.BOVI_POSTMAN_CLAVE || '' : '';
    if (desktop && !/^[a-zA-Z0-9_-]{16,64}$/.test(clave)) {
        console.error('Se requiere una clave temporal de 16 a 64 caracteres alfanuméricos, guion o guion bajo.');
        process.exitCode = 1;
        return;
    }
    const newman = desktop ? null : require('../storage/framework/testing/postman/node_modules/newman');
    process.env.NO_PROXY = process.env.no_proxy = '127.0.0.1,localhost';
    const php = spawn('php', [__dirname + '/laravel.php'], {
        windowsHide: true,
        env: {
            ...process.env, BOVI_NEWMAN: '1', APP_ENV: 'testing', APP_DEBUG: 'false',
            DB_CONNECTION: 'mysql', DB_DATABASE: 'bovicontrol_testing', DB_URL: '',
            CACHE_STORE: 'array', SESSION_DRIVER: 'array', QUEUE_CONNECTION: 'sync',
            LOG_CHANNEL: 'null', BOVI_POSTMAN_CLAVE: clave,
            BOVI_LECHE_SEMANAL: semanal ? '1' : '0', BOVI_FACTURACION_HISTORICA: facturacion ? '1' : '0',
        },
        stdio: ['pipe', 'pipe', 'ignore'],
    });
    const lines = createInterface({ input: php.stdout })[Symbol.asyncIterator]();
    const leer = async () => JSON.parse((await lines.next()).value);
    const nonce = randomUUID();
    let base;
    let ocupado = false;
    const server = createServer(async (req, res) => {
        if (ocupado || req.headers['x-bovi-prueba'] !== nonce || !/^\/api\/v1(\/|$)/.test(req.url)) {
            return res.writeHead(403).end();
        }
        ocupado = true;
        try {
            let body = '';
            for await (const chunk of req) body += chunk;
            php.stdin.write(JSON.stringify({
                url: base + req.url, method: req.method, body,
                authorization: req.headers.authorization || '',
                accept: req.headers.accept || '', type: req.headers['content-type'] || '',
            }) + '\n');
            const result = await leer();
            res.setHeader('X-Bovi-Entorno', 'bovicontrol_testing');
            res.writeHead(result.status, result.headers).end(result.body);
        } catch {
            res.writeHead(500).end();
        } finally {
            ocupado = false;
        }
    });
    try {
        const admin = await leer();
        console.log('MySQL confirmado en bovicontrol_testing. Transacción abierta.');
        await new Promise((resolve, reject) => server.once('error', reject).listen(0, '127.0.0.1', resolve));
        base = 'http://127.0.0.1:' + server.address().port;
        if (desktop) {
            console.log('base_url =', base + '/api/v1', '\nusername =', admin.username, '\nprueba =', nonce);
            console.log('Pulsa Enter para revertir al terminar. Cierre automático en tres minutos.');
            await new Promise(resolve => {
                const timer = setTimeout(resolve, 180000);
                process.stdin.once('data', () => { clearTimeout(timer); resolve(); });
            });
            process.stdin.pause();
            return;
        }
        const variables = { ...admin, base_url: base + '/api/v1', prueba: nonce };
        for (const entry of environment.values) {
            if (entry.value || !(entry.key in variables)) throw Error();
            entry.value = variables[entry.key];
        }
        const summary = await new Promise((resolve, reject) => newman.run({
            collection, environment, reporters: [], silent: true, ignoreRedirects: true,
            timeout: 90000, timeoutRequest: 10000, timeoutScript: 3000,
        }, (err, result) => err ? reject(err) : resolve(result)));
        const { stats, failures, executions } = summary.run;
        const count = collection.item.reduce((n, folder) => n + folder.item.length, 0);
        const codes = [...new Set(executions.map(e => e.response?.code))].sort();
        console.log(stats.requests.total, 'solicitudes,', stats.assertions.total, 'aserciones,', failures.length, 'fallos');
        console.log('HTTP', codes.join(', '));
        for (const f of failures) {
            const e = executions.find(e => e.item.name === f.source?.name);
            console.error(f.source?.name, f.error?.name, e?.response?.code,
                e?.assertions?.filter(a => a.error).map(a => a.assertion));
            if (e?.response?.code === 422) console.error(Object.keys(e.response.json().errors || {}));
        }
        if (failures.length || executions.length !== count || executions.some(e => !e.assertions?.length)
            || !estados.every(c => codes.includes(c))) {
            process.exitCode = 1;
        }
    } finally {
        if (server.listening) await new Promise(resolve => server.close(resolve));
        php.stdin.end();
        if (!(await leer()).revertido) throw Error();
        console.log('Rollback confirmado en bovicontrol_testing. Conteos sin cambios.');
    }
}

validar().catch(() => {
    console.error('Validación incompleta. Revisar dependencias, esquema de pruebas y conexión con Laravel.');
    process.exitCode = 1;
});
