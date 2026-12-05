const { contextBridge, ipcRenderer } = require('electron');

// تُستخدم من public/js/nextstore-printer.js وشاشة الإعدادات
contextBridge.exposeInMainWorld('electronAPI', {
    isElectron: true,
    clientLicense: (a) => ipcRenderer.invoke('ns:client-license', a), // التابع بيكلم سيرفر التراخيص بنفسه
    getPrinters: () => ipcRenderer.invoke('ns:get-printers'),
    silentPrint: (payload) => ipcRenderer.invoke('ns:silent-print', payload),
    openDrawer: (printer) => ipcRenderer.invoke('ns:open-drawer', printer),
    getMachineId:() => ipcRenderer.invoke('ns:machine-id'),
    quit: () => ipcRenderer.invoke('ns:quit'),
    getAppInfo: () => ipcRenderer.invoke('ns:app-info'),
    getNetwork: () => ipcRenderer.invoke('ns:network-get'),
    setNetwork: (n) => ipcRenderer.invoke('ns:network-set', n),
    attention: () => ipcRenderer.invoke('ns:attention'), // تنبيه أمني: وميض في شريط المهام
    draftSave: (id, json) => ipcRenderer.invoke('ns:draft-save', id, json),
    draftRemove: (id) => ipcRenderer.invoke('ns:draft-remove', id),
    draftList: () => ipcRenderer.invoke('ns:draft-list'),
    updateDownload: (o) => ipcRenderer.invoke('ns:update-download', o), // تحديث البرنامج: تحميل كامل + بصمة، وبعدين تثبيت
    updateInstall: (file, version) => ipcRenderer.invoke('ns:update-install', file, version),
    onUpdateProgress: (cb) => { const f = (_e, p) => cb(p); ipcRenderer.on('ns:update-progress', f); return () => ipcRenderer.removeListener('ns:update-progress', f); },
});
