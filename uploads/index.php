<?php
// Silence is golden. Prevent directory listing.
header('HTTP/1.0 403 Forbidden');
exit('Access denied. Directory listing is not permitted.');

