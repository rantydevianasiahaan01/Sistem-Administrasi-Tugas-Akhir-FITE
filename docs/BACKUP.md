# Cadangan & Pemulihan (NFR-21)

Target: cadangan **harian**, disimpan **30 hari**, mencakup basis data PostgreSQL dan berkas unggahan
(`storage/app/private`: proposal, bukti pendaftaran, LA mingguan, formulir bimbingan, dokumen).

## Windows (pengembangan / server kampus)

```powershell
.\scripts\backup.ps1                 # cadangan ke .\backups, hapus yang > 30 hari
.\scripts\backup.ps1 -Tujuan D:\Cadangan\TA -Hari 30
```

Jadwal harian lewat Task Scheduler (jalankan PowerShell sebagai Administrator sekali):

```powershell
$aksi = New-ScheduledTaskAction -Execute 'powershell.exe' `
    -Argument '-NoProfile -ExecutionPolicy Bypass -File "D:\PERKULIAHAN\SEMESTER 5\Sistem-Administrasi-Tugas-Akhir-FITE\scripts\backup.ps1"'
$pemicu = New-ScheduledTaskTrigger -Daily -At 1:00am
Register-ScheduledTask -TaskName 'Cadangan TA FITE' -Action $aksi -Trigger $pemicu
```

## Linux (server produksi)

```bash
scripts/backup.sh 30 /var/backups/ta-fite
# crontab -e  → setiap hari pukul 01.00 WIB
0 1 * * * cd /srv/ta-fite && scripts/backup.sh 30 /var/backups/ta-fite >> storage/logs/backup.log 2>&1
```

## Pemulihan

```bash
# basis data (hapus isi lama lalu pulihkan)
pg_restore --clean --if-exists -h 127.0.0.1 -U ta -d ta_paperless backups/db-20261214-0100.dump
# di Windows dengan Docker:
docker cp backups\db-20261214-0100.dump ta-paperless-pg:/tmp/r.dump
docker exec ta-paperless-pg pg_restore --clean --if-exists -U ta -d ta_paperless /tmp/r.dump

# berkas unggahan
Expand-Archive backups\berkas-20261214-0100.zip -DestinationPath storage\app\private -Force   # Windows
tar -xzf backups/berkas-20261214-0100.tar.gz -C storage/app                                    # Linux
```

Uji pemulihan minimal sekali per semester ke basis data terpisah (mis. `ta_pulih`) sebelum dipakai.
Folder `backups/` diabaikan git: **jangan** unggah cadangan (berisi hash kata sandi & data pribadi) ke GitHub.
