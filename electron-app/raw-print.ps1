# NextStore: بيبعت بايتات خام (أوامر ESC/POS زي القص) للطابعة عن طريق الـ spooler. بيفضل شغال ويقرا من stdin سطر لكل أمر: اسم_الطابعة|base64
Add-Type -TypeDefinition @"
using System; using System.Runtime.InteropServices;
public static class NsRaw {
    [StructLayout(LayoutKind.Sequential, CharSet = CharSet.Unicode)] public class DocInfo { public string Name; public string Output; public string Type; }
    [DllImport("winspool.drv", CharSet = CharSet.Unicode, SetLastError = true)] static extern bool OpenPrinter(string p, out IntPtr h, IntPtr d);
    [DllImport("winspool.drv")] static extern bool ClosePrinter(IntPtr h);
    [DllImport("winspool.drv", CharSet = CharSet.Unicode)] static extern int StartDocPrinter(IntPtr h, int level, DocInfo d);
    [DllImport("winspool.drv")] static extern bool EndDocPrinter(IntPtr h);
    [DllImport("winspool.drv")] static extern bool StartPagePrinter(IntPtr h);
    [DllImport("winspool.drv")] static extern bool EndPagePrinter(IntPtr h);
    [DllImport("winspool.drv")] static extern bool WritePrinter(IntPtr h, byte[] b, int n, out int written);
    public static bool Send(string printer, byte[] data) {
        IntPtr h; if (!OpenPrinter(printer, out h, IntPtr.Zero)) return false;
        bool ok = false;
        if (StartDocPrinter(h, 1, new DocInfo { Name = "NextStore", Type = "RAW" }) != 0) {
            StartPagePrinter(h); int w; ok = WritePrinter(h, data, data.Length, out w); EndPagePrinter(h); EndDocPrinter(h);
        }
        ClosePrinter(h); return ok;
    }
}
"@
[Console]::Out.WriteLine('ready')
while ($null -ne ($line = [Console]::In.ReadLine())) {
    $i = $line.LastIndexOf('|')
    try { $ok = [NsRaw]::Send($line.Substring(0, $i), [Convert]::FromBase64String($line.Substring($i + 1))) } catch { $ok = $false }
    [Console]::Out.WriteLine($(if ($ok) { 'ok' } else { 'fail' }))
}
