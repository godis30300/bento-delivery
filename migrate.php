<?php
require __DIR__ . '/db.php';
migrate(database());
echo "Orders schema ready.\n";
