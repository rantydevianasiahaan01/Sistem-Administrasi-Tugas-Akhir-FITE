const path = require('path');
require('dotenv').config({ path: path.resolve(__dirname, '..', '.env') });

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
  development: { ...base, database: process.env.DB_DATABASE || 'ta_paperless' },
  test: { ...base, database: process.env.DB_DATABASE_TEST || 'ta_paperless_test' },
  production: { ...base, database: process.env.DB_DATABASE },
};
