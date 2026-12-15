const fs = require('fs');
const path = require('path');

// schema/.env dipakai untuk pengembangan/tes lokal (mis. DB_DATABASE_TEST).
// Di server, cukup .env Laravel di akar repo; fallback ini membuat `npm run db:migrate`
// membaca DB_* yang sama tanpa menduplikasi kredensial. Dotenv tidak menimpa env proses,
// jadi nilai dari docker-compose (env_file) tetap menang.
const envSchema = path.resolve(__dirname, '..', '.env');
const envRoot = path.resolve(__dirname, '..', '..', '.env');
require('dotenv').config({ path: fs.existsSync(envSchema) ? envSchema : envRoot });

const base = {
  username: process.env.DB_USERNAME,
  password: process.env.DB_PASSWORD,
  host: process.env.DB_HOST || '127.0.0.1',
  port: Number(process.env.DB_PORT || 5432),
  dialect: 'postgres',
  define: { underscored: true },
  migrationStorageTableName: 'sequelize_meta',
  logging: false,
};

module.exports = {
  development: { ...base, database: process.env.DB_DATABASE || 'ta_fite' },
  test: { ...base, database: process.env.DB_DATABASE_TEST || 'ta_fite_test' },
  production: { ...base, database: process.env.DB_DATABASE },
};
