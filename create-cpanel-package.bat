@echo off
echo ==============================================
echo MATESE - Create cPanel Upload Package
echo ==============================================
echo.

echo Creating folder: cpanel-upload
if exist "cpanel-upload" rmdir /s /q "cpanel-upload"
mkdir "cpanel-upload"

echo.
echo Copying root files...
copy "index.html" "cpanel-upload\" 
copy "api.php" "cpanel-upload\"
copy ".htaccess" "cpanel-upload\"
copy "matese_data.json" "cpanel-upload\"

echo.
echo Copying HTML pages...
copy "admin.html" "cpanel-upload\"
copy "akademik.html" "cpanel-upload\"
copy "it-stream.html" "cpanel-upload\"
copy "kompetisi.html" "cpanel-upload\"
copy "publication-form.html" "cpanel-upload\"
copy "publikasi.html" "cpanel-upload\"
copy "submission-form.html" "cpanel-upload\"

echo.
echo Copying assets...
copy "MATESE LOGO.jpeg" "cpanel-upload\"

echo.
echo Creating uploads folder...
mkdir "cpanel-upload\uploads"
copy "uploads\*.*" "cpanel-upload\uploads\"

echo.
echo ==============================================
echo Package created in: cpanel-upload\
echo ==============================================
echo.
echo Next steps:
echo 1. Zip the cpanel-upload folder
echo 2. Upload to cPanel File Manager
echo 3. Extract to public_html
echo.
pause
