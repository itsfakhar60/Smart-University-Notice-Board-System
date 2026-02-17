<?php
// Script to create avatar images for admin, HOD, and student users

// Admin avatar - blue background with "A" text
$admin_img = imagecreatetruecolor(200, 200);
$blue = imagecolorallocate($admin_img, 41, 98, 255);
$white = imagecolorallocate($admin_img, 255, 255, 255);
imagefill($admin_img, 0, 0, $blue);
imagefilledellipse($admin_img, 100, 100, 180, 180, $white);
imagefilledellipse($admin_img, 100, 100, 170, 170, $blue);
// Add text "A" in the center
$font = 5; // Built-in font
$text = "A";
$text_width = imagefontwidth($font) * strlen($text);
$text_height = imagefontheight($font);
$x = (200 - $text_width) / 2;
$y = (200 - $text_height) / 2 + $text_height;
imagestring($admin_img, $font, $x, $y - 10, $text, $white);
// Save the image
imagepng($admin_img, 'admin-avatar.png');
imagedestroy($admin_img);

// HOD avatar - green background with "H" text
$hod_img = imagecreatetruecolor(200, 200);
$green = imagecolorallocate($hod_img, 40, 167, 69);
$white = imagecolorallocate($hod_img, 255, 255, 255);
imagefill($hod_img, 0, 0, $green);
imagefilledellipse($hod_img, 100, 100, 180, 180, $white);
imagefilledellipse($hod_img, 100, 100, 170, 170, $green);
// Add text "H" in the center
$font = 5; // Built-in font
$text = "H";
$text_width = imagefontwidth($font) * strlen($text);
$text_height = imagefontheight($font);
$x = (200 - $text_width) / 2;
$y = (200 - $text_height) / 2 + $text_height;
imagestring($hod_img, $font, $x, $y - 10, $text, $white);
// Save the image
imagepng($hod_img, 'hod-avatar.png');
imagedestroy($hod_img);

// Student avatar - orange background with "S" text
$student_img = imagecreatetruecolor(200, 200);
$orange = imagecolorallocate($student_img, 255, 153, 51);
$white = imagecolorallocate($student_img, 255, 255, 255);
imagefill($student_img, 0, 0, $orange);
imagefilledellipse($student_img, 100, 100, 180, 180, $white);
imagefilledellipse($student_img, 100, 100, 170, 170, $orange);
// Add text "S" in the center
$font = 5; // Built-in font
$text = "S";
$text_width = imagefontwidth($font) * strlen($text);
$text_height = imagefontheight($font);
$x = (200 - $text_width) / 2;
$y = (200 - $text_height) / 2 + $text_height;
imagestring($student_img, $font, $x, $y - 10, $text, $white);
// Save the image
imagepng($student_img, 'student-avatar.png');
imagedestroy($student_img);

echo "Avatar images created successfully!";
?>
