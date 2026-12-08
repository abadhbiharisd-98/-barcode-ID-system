const fs = require('fs');
const path = require('path');
const mysql = require('mysql2/promise');

function getArg(name) {
  const prefix = `--${name}=`;
  const found = process.argv.find((arg) => arg.startsWith(prefix));
  return found ? found.slice(prefix.length) : '';
}

async function main() {
  const host = getArg('host') || process.env.DB_SERVER || process.env.DB_HOST || 'mysql-32d19a6e-abadhbihari-33eb.f.aivencloud.com';
  const port = Number(getArg('port') || process.env.DB_PORT || 12893);
  const user = getArg('user') || process.env.DB_USERNAME || process.env.DB_USER || 'avnadmin';
  const password = getArg('password') || process.env.DB_PASSWORD || process.env.DB_PASS || '';
  const database = getArg('database') || process.env.DB_NAME || 'defaultdb';

  if (!password) {
    console.error('ERROR: Aiven MySQL password missing. Pass DB_PASSWORD env var or --password=<your_password>.');
    process.exit(1);
  }

  const sqlPath = path.resolve(__dirname, '..', 'tracking', 'tracking', 'database', 'tracking_db.sql');
  if (!fs.existsSync(sqlPath)) {
    console.error(`ERROR: SQL file not found at ${sqlPath}`);
    process.exit(1);
  }

  const sqlContent = fs.readFileSync(sqlPath, 'utf8');

  console.log(`Connecting to Aiven MySQL at ${host}:${port} as ${user} (SSL enabled)...`);
  const connection = await mysql.createConnection({
    host,
    port,
    user,
    password,
    ssl: { rejectUnauthorized: false },
    multipleStatements: true,
    connectTimeout: 15000,
  });

  try {
    await connection.query(`CREATE DATABASE IF NOT EXISTS \`${database.replace(/`/g, '')}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;`);
    await connection.query(`USE \`${database.replace(/`/g, '')}\`;`);
    console.log(`Database '${database}' selected.`);

    await connection.query(sqlContent);
    console.log('SQL dump imported successfully.');

    const [tables] = await connection.query('SHOW TABLES;');
    console.log('Tables verified:', tables.map((r) => Object.values(r)[0]).join(', '));

    const [admins] = await connection.query("SELECT id, username, name, type FROM users WHERE username = 'admin' LIMIT 1;");
    if (admins.length > 0) {
      console.log('Admin user verified:', admins[0]);
    } else {
      console.warn('WARNING: Admin user not found in users table!');
    }
  } finally {
    await connection.end();
  }
}

main().catch((err) => {
  console.error('Setup failed:', err.message);
  process.exit(1);
});
