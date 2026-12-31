<?php

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Product;
use App\Domain\Extraction\Models\ExtractionResult;
use App\Domain\Submission\Jobs\PublishSubmissionAssets;
use App\Domain\Submission\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => config(['screenshots.disk' => 'database']));

it('keeps every byte of a file and supports what the app does with files', function () {
    $disk = Storage::disk('database');
    $bytes = random_bytes(70_000)."\0\xFF'\\";

    expect($disk->put('submissions/1/logo.webp', $bytes, ['visibility' => 'private', 'mimetype' => 'image/webp']))->toBeTrue()
        ->and($disk->get('submissions/1/logo.webp'))->toBe($bytes)
        ->and($disk->size('submissions/1/logo.webp'))->toBe(strlen($bytes))
        ->and($disk->mimeType('submissions/1/logo.webp'))->toBe('image/webp')
        ->and($disk->lastModified('submissions/1/logo.webp'))->toBeGreaterThan(time() - 60);

    $disk->put('submissions/1/logo.webp', 'new');
    $disk->copy('submissions/1/logo.webp', 'products/1/logo.webp');
    $disk->put('submissions/10/logo.webp', 'other');
    expect($disk->get('products/1/logo.webp'))->toBe('new')
        ->and($disk->allFiles('submissions'))->toBe(['submissions/1/logo.webp', 'submissions/10/logo.webp']);

    $disk->deleteDirectory('submissions/1');
    expect($disk->exists('submissions/1/logo.webp'))->toBeFalse()
        ->and($disk->exists('submissions/10/logo.webp'))->toBeTrue();
});

it('shows captured images to the maker, and to everyone once the listing is published', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);
    $product = Product::factory()->create(['status' => ProductStatus::Published, 'logo_path' => null]);
    $submission = Submission::factory()->create(['user_id' => $user->id, 'product_id' => $product->id, 'status' => 'ready']);
    $image = fn (string $kind) => ['path' => "submissions/{$submission->id}/{$kind}-0123456789abcdef.webp", 'width' => 9, 'height' => 9, 'bytes' => 4, 'mime' => 'image/webp'];
    ExtractionResult::factory()->create(['submission_id' => $submission->id, 'assets' => [
        'screenshots' => ['desktop' => $image('screenshot-desktop'), 'gallery' => [$image('gallery')]], 'images' => ['logo' => $image('logo')], 'chosen_logo' => ['kind' => 'logo', 'reason' => 'x'], 'skipped' => [],
    ]]);
    Storage::disk('database')->put($image('logo')['path'], 'logo');
    Storage::disk('database')->put($image('screenshot-desktop')['path'], 'shot');
    Storage::disk('database')->put($image('gallery')['path'], 'extra');

    expect($this->actingAs($user)->get("/submissions/{$submission->id}/assets/logo")->assertOk()->streamedContent())->toBe('logo')
        ->and($this->get("/submissions/{$submission->id}/assets/screenshot")->assertOk()->assertHeader('Content-Type', 'image/webp')->streamedContent())->toBe('shot');

    (new PublishSubmissionAssets($submission->id))->handle();
    auth()->logout();
    expect($this->get('/media/'.$product->fresh()->logo_path)->assertOk()->streamedContent())->toBe('logo');
    expect($product->images()->orderBy('sort_order')->get()->map(fn ($i) => $this->get('/media/'.$i->path)->assertOk()->streamedContent())->all())->toBe(['shot', 'extra']);
    $this->get("/submissions/{$submission->id}/assets/logo")->assertRedirect('/login');
});
