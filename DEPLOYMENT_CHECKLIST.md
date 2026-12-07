# AwardSpace deployment checklist

- [ ] Create the AwardSpace hosting account and public subdomain.
- [ ] Create MySQL database and database user in the hosting panel.
- [ ] Import `backend/schema.sql` using phpMyAdmin.
- [ ] Copy the exact database host/name/user/password into `backend/api/config.php`.
- [ ] Upload backend files to the public web directory.
- [ ] Confirm HTTPS is enabled.
- [ ] Confirm `storage/pdfs` is writable by PHP and not directly web-readable.
- [ ] Test `POST https://YOUR-DOMAIN/api/index.php?action=login` with each seeded account.
- [ ] Replace `Api.BASE_URL` in Android with the deployed HTTPS endpoint.
- [ ] Build and run the Android app; test both roles and every permission.
- [ ] Complete PDF viewer and edit UI, then generate a signed release APK.
