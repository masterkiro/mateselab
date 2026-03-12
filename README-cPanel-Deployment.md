# MATESE Lab Website - cPanel Deployment Guide

## Project Overview
This is a **PHP-based website** that runs perfectly on cPanel. It includes:
- Frontend: HTML/CSS/JS (Tailwind, Font Awesome)
- Backend: PHP API (api.php)
- Database: JSON file (matese_data.json)
- Uploads: Local folder for gallery images

---

## Step 1: Prepare Files for Upload

### Files to Upload (keep folder structure):
```
/* Root Files */
index.html
api.php
.htaccess
matese_data.json

/* HTML Pages */
admin.html
akademik.html
it-stream.html
kompetisi.html
publication-form.html
publikasi.html
submission-form.html

/* Assets */
MATESE LOGO.jpeg

/* Uploads Folder - Upload ALL images inside */
uploads/
```

### Files NOT needed for cPanel:
- server.js (Node.js - for local development only)
- package.json (Node.js dependencies)
- coastal-mercury-486509-k8-c710955869a5.json (Google API - not needed)

---

## Step 2: Upload to cPanel

### Method A: File Manager
1. Login to cPanel → File Manager
2. Navigate to `public_html` (or your subdomain folder)
3. Click "Upload" → Upload all files
4. Make sure "uploads" folder has permissions: 755

### Method B: FTP
Upload all files to `public_html/your-subdomain/`

---

## Step 3: Set Permissions

After upload, set these permissions:
- `uploads/` folder → 755 or 775
- `matese_data.json` → 644 (writable by PHP)

In cPanel File Manager:
1. Right-click on `uploads/` → Change Permissions → 755
2. Right-click on `matese_data.json` → Change Permissions → 644

---

## Step 4: Configure PHP Version (Recommended)

In cPanel:
1. Go to "MultiPHP Manager" or "PHP Version"
2. Select your domain
3. Choose PHP 8.0 or higher
4. Enable these PHP extensions (if available):
   - fileinfo
   - json

---

## Step 5: Test Your Website

Visit your domain:
- Main site: `https://yourdomain.com/`
- Admin panel: Click "Login Admin" → Username: `admin` → Password: `admin123`

---

## Important Notes

### 1. Admin Credentials
Default login (can be changed in api.php):
- Username: `admin`
- Password: `admin123`

### 2. Data Storage
All data (publications, gallery, submissions) is stored in:
- `matese_data.json` - Main database

### 3. Image Uploads
Gallery images are stored in:
- `uploads/` folder

### 4. URL Structure
The .htaccess file handles pretty URLs:
- `yourdomain.com/publikasi` → loads publikasi.html
- `yourdomain.com/admin` → loads admin.html

---

## Troubleshooting

### Issue: "403 Forbidden" or "500 Error"
**Solution:**
1. Check file permissions (uploads folder: 755, json: 644)
2. Check PHP version in cPanel
3. Check error logs in cPanel → Error Logs

### Issue: Images not uploading
**Solution:**
1. Make sure uploads folder exists
2. Set uploads folder permission to 755 or 775
3. Check PHP error log

### Issue: Login not working
**Solution:**
1. Clear browser cache
2. Make sure cookies are enabled
3. Check matese_data.json is writable (644)

---

## Backup & Maintenance

### To backup:
Simply download these files from cPanel:
- matese_data.json
- All files in uploads/

### To restore:
Upload the backed up files to the same locations.

---

## Support
For issues, check cPanel Error Logs at: cPanel → Metrics → Errors
