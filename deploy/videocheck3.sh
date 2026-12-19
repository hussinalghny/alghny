#!/usr/bin/env bash
# Club Iraqi — video format details (H.264 profile, bit depth, audio). Read-only.
set -uo pipefail
T=""
for d in "$HOME/domains/clubiraqi.online/public_html" "$HOME/public_html" "$PWD"; do
  [ -z "$T" ] && [ -f "$d/config/config.php" ] && T="$d"
done
[ -d "$T" ] || { echo "site folder not found"; exit 1; }
for f in $(ls -t "$T"/uploads/videos/*/*.* 2>/dev/null | head -5); do
  echo "=== ${f#$T/} ($(du -h "$f" | cut -f1))"
  php -r '
    $f=$argv[1]; $s=filesize($f); $h=fopen($f,"rb");
    // read the moov box wherever it is
    $p=0; $moov="";
    while ($p+8<=$s) { fseek($h,$p); $hd=fread($h,16); $n=unpack("N",substr($hd,0,4))[1]; $t=substr($hd,4,4);
      if ($n===1) $n=unpack("J",substr($hd,8,8))[1]; elseif ($n===0) $n=$s-$p;
      if ($t==="moov") { fseek($h,$p); $moov=fread($h,min($n,64<<20)); break; } if ($n<8) break; $p+=$n; }
    if ($moov==="") { echo "no moov found\n"; exit; }
    $prof=[66=>"Baseline",77=>"Main",88=>"Extended",100=>"High",110=>"High 10 (10-bit!)",122=>"High 4:2:2 (10-bit!)",244=>"High 4:4:4 (!)"];
    foreach (["avc1","avc3","hvc1","hev1","ap4h","apcn","apch","apcs","av01"] as $c) {
      $o=strpos($moov,$c); if ($o===false) continue;
      $w=unpack("n",substr($moov,$o+4+24,2))[1]; $hh=unpack("n",substr($moov,$o+4+26,2))[1];
      echo "video: $c {$w}x{$hh}\n";
      if ($c==="avc1"||$c==="avc3") { $a=strpos($moov,"avcC",$o); if ($a!==false) { $pi=ord($moov[$a+5]); $lv=ord($moov[$a+7]);
        echo "H.264 profile: ".($prof[$pi]??"id $pi")."  level ".($lv/10)."\n"; } }
    }
    foreach (["mp4a"=>"AAC","ac-3"=>"AC-3 (Dolby)","ec-3"=>"E-AC-3 (Dolby)","Opus"=>"Opus","lpcm"=>"PCM","sowt"=>"PCM (sowt)","twos"=>"PCM (twos)","ipcm"=>"PCM","fLaC"=>"FLAC",".mp3"=>"MP3","alac"=>"ALAC"] as $k=>$v) if (strpos($moov,$k)!==false) echo "audio: $v\n";
    if (preg_match_all("/\x00\x00\x00.(trak)/s",$moov,$m)) echo "tracks: ".count($m[0])."\n";
  ' "$f"
done
