<?php
// Generate 192x192 icon
$img = imagecreatetruecolor(192, 192);
$bg  = imagecolorallocate($img, 26, 35, 126); // #1a237e
$fg  = imagecolorallocate($img, 255, 255, 255);
imagefill($img, 0, 0, $bg);
imagestring($img, 5, 75, 85, 'BMS', $fg);
imagepng($img, 'icon-192.png');
imagedestroy($img);

// Generate 512x512 icon
$img = imagecreatetruecolor(512, 512);
$bg  = imagecolorallocate($img, 26, 35, 126);
$fg  = imagecolorallocate($img, 255, 255, 255);
imagefill($img, 0, 0, $bg);
imagestring($img, 5, 220, 240, 'BMS', $fg);
imagepng($img, 'icon-512.png');
imagedestroy($img);

echo "Icons generated!";
?>