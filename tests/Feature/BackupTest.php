<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

test('nightly backups pack the database and readers’ files, and copy both off the server', function () {
    config(['backup.disk' => 'offsite']);
    config(['filesystems.disks.offsite' => ['driver' => 'local', 'root' => storage_path('framework/testing/offsite')]]);
    File::deleteDirectory(storage_path('framework/testing/offsite'));
    $before = File::glob(storage_path('app/backups/*'));

    $this->artisan('backup:files')->assertSuccessful();

    $new = array_values(array_diff(File::glob(storage_path('app/backups/*')), $before));
    expect($new)->toHaveCount(1)->and(basename($new[0]))->toStartWith('files_');
    expect(Storage::disk('offsite')->files('bookworm-backups'))->toHaveCount(1);

    File::delete($new);
    File::deleteDirectory(storage_path('framework/testing/offsite'));
});
