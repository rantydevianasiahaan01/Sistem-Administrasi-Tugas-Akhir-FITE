// Mencetak SQL semua migrasi tanpa Sequelize: node tests/print-sql.js migrations up > up.sql
// Harness: memuat migrasi Sequelize, mengumpulkan SQL lewat queryInterface tiruan.
const fs = require('fs'), path = require('path');
const dir = process.argv[2], direction = process.argv[3] || 'up';
const out = [];
const qi = { sequelize: { query: async (sql) => { out.push(sql + ';'); }, transaction: async (cb) => cb('T') } };
(async () => {
  let files = fs.readdirSync(dir).filter(f => f.endsWith('.js')).sort();
  if (direction === 'down') files = files.reverse();
  for (const f of files) { out.push(`-- ${f}`); await require(path.join(dir, f))[direction](qi, {}); }
  process.stdout.write('BEGIN;\n' + out.join('\n') + '\nCOMMIT;\n');
})();
