-- 2026-11-29: attachments live on this server (copied from cPanel os/uploads
-- with /home/claude/ost-attach-sync.py, then rsync to /srv/ost-old-uploads).
-- The prod config points at /home/compumatik/public_html/os/uploads.
UPDATE ost_config SET upload_dir='/srv/ost-old-uploads';
