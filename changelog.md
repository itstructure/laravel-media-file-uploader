### CHANGE LOG:

**1.2.2 December 1, 2026:**
- LICENSE: copyright years 2024-2026.

**1.2.1 November 30, 2026:**
- README: two bigger previews instead of three, to see the details better.

**1.2.0 November 30, 2026:**
- Bootstrap 5 support. Bootstrap 4 works as before.
- jQuery is not needed anymore. The scripts `file-setter.js` and `file-manager.js` are rewritten in plain JavaScript. The modal window is opened by Bootstrap 5, by Bootstrap 4 with jQuery, or by the package itself, if there is no Bootstrap JavaScript on a page. The `callbackBeforeInsert` option of FileSetter works with jQuery and without it.
- Fix: if a page had several FileSetters (for example a thumbnail and album files), the file manager took the file type and `sub_dir` of the first FileSetter on the page. With `checkExtensionByFileType = true` it was not possible to upload, for example, an audio file into an audio album. Now the settings of the FileSetter, which opened the file manager, are used.
- Fix: `modal.css` changed all modal windows of a site. Now only the modal windows of FileSetter are changed.
- Fix: a canceled upload block in the upload manager was only hidden, and the "Upload" button in the header uploaded its file too. Now a canceled block is removed.
- Fix: a title and a description of a chosen file are inserted as a text, not as HTML.
- FileSetter buttons have `btn-outline-secondary` class: they look like buttons in Bootstrap 4 and 5 (`btn-default` exists only in AdminLTE, it looks there as before).
- Album form: `mb-3` class for Bootstrap 5.
- README: `'visibility' => 'public'` for the local disk. Without it the upload folders get `700` permissions, and a web server, which works under another user (often in Docker), gives an error 403 for the files.
- **Note!** After updating publish the assets again: `php artisan uploader:publish --only=assets --force`. If you published the views, publish them again too: `php artisan uploader:publish --only=views --force`. Old published assets still work with the new views.

**1.1.0 November 30, 2026:**
- Fix: deleting a file deleted the whole folder of the file. A folder name is random (4 symbols), so on a big site two different files could get one folder, and deleting one of them deleted the other one. Now only the file and its thumbs are deleted, then the folders, if they are empty. Also a new file always gets a folder, which does not exist yet.
- Fix: saving an owner model from code without file attributes (for example `$product->update(['price' => 500])`) removed all its file and album links. Now links are updated only for the passed attributes. A form with FileSetter works as before.
- Fix: the `mediafiles` migration failed on MySQL (a default value of a `json` column). The default `{}` is set in the `Mediafile` model now.
- Fix: uploading did not work on Laravel 8 (`fileExists()` method). Now `exists()` is used.
- Fix: the `imagine/imagine` library (thumbnails) was not in dependencies. Now it is installed with the package.
- Fix: `sub_dir` of an upload request could contain `..`. Now only normal folder names are used from it.
- Fix: an error 400 showed an internal error text (paths, SQL). Now it is shown only if `APP_DEBUG=true`, and the error is written to the log.
- Fix: downloading a not existing file gives an error 404 instead of 500.
- Fix: the album type is taken from the album controller, not from the request. The hidden `type` field is removed from the album form.
- The config is merged in `register()`.
- **Note!** The minimal versions are Laravel **8.37** and PHP **7.3** now. Versions 1.0.x declared Laravel 6 and 7, but the migrations (anonymous classes) and uploading did not work there.
- Require `itstructure/laravel-grid-view` `^1.4.0`.
- Add tests (PHPUnit + Orchestra Testbench) for all supported PHP and Laravel versions, on SQLite, PostgreSQL and MySQL.
- Add GitHub Actions workflow to run tests and a tests badge to README.
- Add `.gitattributes` to exclude tests and README screenshots from the package archive.
- README: a "Security" section (the routes are open and any file type is allowed by default, how to protect them) and a "Tests" section.

**1.0.8 June 20, 2026:**
- Solve issue for php 8.4+ when implicitly marking parameter as nullable is deprecated.

**1.0.7 June 14, 2026:**
- Add Laravel 13 support.

**1.0.6 October 25, 2025:**
- Improve scrutinizer config to run with composer 2.

**1.0.5 February 28, 2025:**
- Fix grid view composer dependency. Fix README.

**1.0.4 February 26, 2025:**
- Add Laravel 12 support.

**1.0.3 July 15, 2024:**
- Fix README.

**1.0.2 July 15, 2024:**
- Fill and improve README.

**1.0.1 July 14, 2024:**
- Fix `laravel-grid-view` dependency to **^1.1.3**.

**1.0.0 July 14, 2024:**
- Finish package development with the first release.
