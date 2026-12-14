<?php

namespace Tests\Feature;

use App\Models\MediaStore;
use App\Services\HotelMedia;
use App\Services\R2Quota;
use App\Services\R2Storage;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class R2QuotaTest extends TestCase
{
    use RefreshDatabase;

    private const CONFIG = ['enabled' => true, 'account' => '0123456789abcdef0123456789abcdef', 'bucket' => 'unit-test', 'key' => 'fake', 'secret' => 'fake'];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        MediaStore::configure(self::CONFIG);
    }

    private function seedLedger(int $reads, int $writes): void
    {
        Storage::disk('local')->put('r2-usage/'.hash('sha256', self::CONFIG['account']).'.json', json_encode(['bytes' => 0, 'days' => [now('UTC')->toDateString() => compact('reads', 'writes')]], JSON_THROW_ON_ERROR));
    }

    public function test_byte_limit_cannot_be_bypassed_by_switching_buckets(): void
    {
        R2Quota::reserve(MediaStore::current(), R2Quota::BYTES);
        MediaStore::configure(array_replace(self::CONFIG, ['bucket' => 'another']));
        $this->mock(R2Storage::class)->shouldNotReceive('put');
        $this->expectException(ValidationException::class);
        HotelMedia::put('rooms/test.webp', 'x', 'image/webp');
    }

    public function test_exhausted_operations_are_blocked_before_sending(): void
    {
        $this->seedLedger(R2Quota::READS, R2Quota::WRITES);
        $r2 = $this->mock(R2Storage::class);
        $r2->shouldNotReceive('read');
        $r2->shouldNotReceive('put');
        $url = HotelMedia::url('r2/'.MediaStore::current()->id.'/rooms/test.webp');
        $this->get($url)->assertStatus(429);
        $this->expectException(ValidationException::class);
        HotelMedia::put('rooms/test.webp', 'x', 'image/webp');
    }

    public function test_private_media_requires_signature_and_serves_video_ranges_after_window_expires(): void
    {
        $this->seedLedger(R2Quota::READS, R2Quota::WRITES);
        $url = HotelMedia::url('r2/'.MediaStore::current()->id.'/room-unit-videos/test.mp4');
        $this->get(str_replace('test.mp4', 'other.mp4', $url))->assertForbidden();
        $this->travel(32)->days();
        $this->mock(R2Storage::class)->shouldReceive('read')->once()->withArgs(fn ($store, $path, $range) => $range === 'bytes=0-2' && $path === 'room-unit-videos/test.mp4')->andReturn(['Body' => Utils::streamFor('abc'), 'ContentRange' => 'bytes 0-2/9', 'ContentLength' => 3]);
        $this->get($url, ['Range' => 'bytes=0-2'])->assertStatus(206)->assertHeader('Content-Range','bytes 0-2/9')->assertStreamedContent('abc');
    }
}
