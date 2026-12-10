<?php
// Removes the temporary QA accounts and QA- test batches created during the UI evidence run.
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$u = App\Shared\Models\User::whereIn('email', ['qa.admin@suka.test', 'qa.staff@suka.test'])->delete();
$b = Illuminate\Support\Facades\DB::table('dessert_batches')->where('item_name', 'like', 'QA-%')->delete();
echo "Removed $u QA accounts and $b QA- batches.\n";
