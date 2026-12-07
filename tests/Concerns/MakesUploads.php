<?php

namespace Tests\Concerns;

use Illuminate\Http\UploadedFile;

trait MakesUploads
{
    /**
     * A real file on disk that is called "photo.jpg" but contains PHP code.
     *
     * UploadedFile::fake() guesses the type from the file NAME, so it cannot
     * test the content check. A real file is read by finfo, like a real upload.
     */
    protected function phpFileDisguisedAsImage(string $name = 'photo.jpg'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'mhv');
        file_put_contents($path, '<?php echo "hacked"; ?>');

        return new UploadedFile($path, $name, 'image/jpeg', null, true);
    }
}