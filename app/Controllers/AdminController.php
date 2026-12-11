<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\Admin\Admin;
use App\Models\Flower\Flower;
use App\Security\JWT\AuthTokenService;
use App\Services\ImageUploader;
use App\Models\Region\Region;
use App\Models\Platform\Platform;

class AdminController
{
    /** GET /admin  or  /admin?edit=ID */
    public function index(): string
    {
        $editId = (int) ($_GET['edit'] ?? 0);
        $edit   = $editId ? Flower::findById($editId) : null;

        return View::render('pages/admin', [
            'title'          => 'Admin · ' . config('site_title'),
            'active'         => 'admin',
            'styles'         => ['admin'],
            'flowers'        => Flower::all(),
            'edit'           => $edit,
            'imageAuthors'   => $edit ? Flower::imageAuthors($editId) : [],
            'currentAdmin'   => $this->currentAdminName(),
            'regionNames'    => Region::names(),
            'regionsEnabled' => (bool) config('admin_region_select', false),
            'platforms' => Platform::all(),
        ]);
    }

    /** POST /admin/save : creates a flower, or updates it when "id" is sent */
    public function save(): void
    {
        $request = new Request();
        $text    = fn(string $key): string => trim((string) $request->input($key, ''));
        $list    = fn(string $key): array => array_values(array_unique(array_filter(
            array_map('trim', explode(',', $text($key)))
        )));
        $regions = config('admin_region_select', false)
            ? array_values(array_intersect(
                array_map('strval', (array) $request->input('regions', [])),
                Region::names()
            ))
            : [(string) config('default_region')];

        $posted = (array) $request->input('links', []);
        $links  = [];
        foreach (Platform::all() as $p) {
            $url = trim((string) ($posted[$p['id']] ?? ''));
            if ($url === '') {
                continue;                         // optional: empty = no link
            }
            if (filter_var($url, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $url)) {
                $links[$p['id']] = $url;
            }
        }

        $data = [
            'name'            => $text('name'),
            'scientific_name' => $text('scientific_name'),
            'description'     => $text('description'),
            'benefits'        => $text('benefits'),
            'edible'          => $text('edible') === 'true' ? 1 : 0,
            'season'          => $text('season'),
            'location'        => $text('location'),
            'instagram'       => $text('instagram'),
            'regions'         => $regions,
            'colors'          => $list('colors'),
            'links'           => $links,
        ];

        if ($data['name'] !== '') {
            $id = (int) $text('id');

            $data['new_images']       = $this->newImages();
            $data['existing_authors'] = $this->existingAuthors($request);
            $data['remove_images']    = array_map('strval', (array) ($_POST['remove_images'] ?? []));

            try {
                if ($id) {
                    foreach (Flower::update($id, $data) as $file) {
                        ImageUploader::delete($file);
                    }
                } else {
                    Flower::create($data);
                }
            } catch (\Throwable $e) {
                foreach ($data['new_images'] as $image) { // DB failed: don't leave orphan files
                    ImageUploader::delete($image['file']);
                }
                throw $e;
            }
        }

        Response::redirect(url('/admin'));
    }

    /**
     * The files uploaded in this form, each with its own "added by".
     * The "added by" inputs are sent in the same order as the files (one row per file),
     * so the row at position $i belongs to the file at position $i.
     * An empty name falls back to the logged-in admin's username.
     *
     * @return array<int, array{file: string, added_by: string}>
     */
    private function newImages(): array
    {
        $saved    = ImageUploader::saveMany('images');   // position => file name
        $names    = array_values((array) (new Request())->input('images_added_by', []));
        $fallback = $this->currentAdminName();

        $images = [];
        foreach ($saved as $position => $file) {
            $name = $this->cleanName($names[$position] ?? '');
            $images[] = ['file' => $file, 'added_by' => $name !== '' ? $name : $fallback];
        }
        return $images;
    }

    /**
     * "Added by" of the images already saved: file => name. Empty = unknown (kept as is).
     *
     * @return array<string, string>
     */
    private function existingAuthors(Request $request): array
    {
        $authors = [];
        foreach ((array) $request->input('existing_added_by', []) as $file => $name) {
            $authors[(string) $file] = $this->cleanName($name);
        }
        return $authors;
    }

    /** Trims and limits a typed name to the column size. Non-text input becomes ''. */
    private function cleanName(mixed $value): string
    {
        return is_string($value) ? mb_substr(trim($value), 0, 120) : '';
    }

    /** Username of the logged-in admin. The JWT only holds the id, so the name is read from the DB. */
    private function currentAdminName(): string
    {
        $payload = AuthTokenService::validate($_COOKIE[AuthTokenService::COOKIE] ?? null);
        $admin   = $payload === null ? null : Admin::findUsernameById((int) ($payload['sub'] ?? 0));

        return (string) ($admin[Admin::USERNAME_LABEL] ?? '');
    }

    /** POST /admin/delete */
    public function destroy(): void
    {
        $id = (int) (new Request())->input('id', 0);
        if ($id) {
            Flower::destroy($id);
        }
        Response::redirect(url('/admin'));
    }
}
