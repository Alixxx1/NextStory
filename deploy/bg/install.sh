#!/usr/bin/env bash
# خدمة شيل خلفية صور الأصناف على سيرفر المالك: Python venv + rembg + نموذج isnet-general-use (~170MB) + systemd على 127.0.0.1:7071
# بتتعاد عادي (idempotent). الاستخدام: bash /var/www/nextstore/deploy/bg/install.sh
set -euo pipefail
D=/opt/ns-cutout
sudo apt-get install -y -qq python3-venv >/dev/null
id nscut >/dev/null 2>&1 || sudo useradd --system --home $D --shell /usr/sbin/nologin nscut
sudo mkdir -p $D/models && sudo chown -R nscut:nscut $D
[ -x $D/venv/bin/python ] || sudo -u nscut python3 -m venv $D/venv
sudo -u nscut $D/venv/bin/pip install -q --upgrade pip
sudo -u nscut $D/venv/bin/pip install -q "rembg[cpu]==2.0.67" pillow
sudo install -o nscut -g nscut -m 644 /var/www/nextstore/deploy/bg/cutout.py $D/cutout.py
# النموذج بيتنزل أول مرة بس (U2NET_HOME)
sudo -u nscut env U2NET_HOME=$D/models $D/venv/bin/python -c "from rembg import new_session; new_session('isnet-general-use')" >/dev/null
sudo tee /etc/systemd/system/ns-cutout.service >/dev/null <<UNIT
[Unit]
Description=NextStore product photo background removal
After=network.target

[Service]
User=nscut
WorkingDirectory=$D
Environment=U2NET_HOME=$D/models OMP_NUM_THREADS=2
ExecStart=$D/venv/bin/python $D/cutout.py 7071
Restart=always
RestartSec=3
# ذروة الصورة ~1.2GB على السيرفر: لو عدّى الحد الخدمة بس اللي بتقع وبترجع (MySQL وPHP في أمان)
MemoryMax=1600M
Nice=5
NoNewPrivileges=true
ProtectSystem=strict
ReadWritePaths=$D
PrivateTmp=true

[Install]
WantedBy=multi-user.target
UNIT
sudo systemctl daemon-reload && sudo systemctl enable --now ns-cutout >/dev/null 2>&1 && sudo systemctl restart ns-cutout
for i in $(seq 1 30); do curl -sf -m 2 http://127.0.0.1:7071/ >/dev/null && { echo "ns-cutout: شغالة"; exit 0; }; sleep 2; done
echo "ns-cutout: ما اشتغلتش" && sudo journalctl -u ns-cutout -n 20 --no-pager && exit 1
