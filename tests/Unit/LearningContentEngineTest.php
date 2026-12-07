<?php

namespace Tests\Unit;

use App\Services\ContentService;
use App\Services\YouTubeService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class LearningContentEngineTest extends TestCase
{
    public function test_content_engine_renders_mathematics_physics_chemistry_and_javanese_unicode(): void
    {
        $service = new ContentService();

        $payload = [
            'version' => '1.0',
            'subject_context' => 'chemistry',
            'blocks' => [
                [
                    'id' => 'b1',
                    'type' => 'formula',
                    'data' => [
                        'mode' => 'math',
                        'latex' => "\\int_{0}^{1} x^2\\,dx = \\frac{1}{3}, \\quad \\sum \\vec{F} = m \\cdot \\vec{a}\\text{ (kg}\\cdot\\text{m/s}^2\\text{)}",
                        'caption' => 'Kalkulus & Hukum II Newton',
                    ],
                ],
                [
                    'id' => 'b2',
                    'type' => 'chemistry',
                    'data' => [
                        'mode' => 'chemistry',
                        'latex' => "\\ce{H2SO4(aq) + 2NaOH(aq) -> Na2SO4(aq) + 2H2O(l)} \\quad \\ce{CO2} \\quad \\ce{Na+}",
                        'caption' => 'Reaksi Stoikiometri Asam Sulfat',
                    ],
                ],
                [
                    'id' => 'b3',
                    'type' => 'javanese_text',
                    'data' => [
                        'script' => '꧋ꦲꦤꦕꦫꦏꦣꦠꦱꦮꦭꦥꦝꦗꦪꦚꦩꦒꦧꦛꦔ꧉',
                        'latin' => 'Hana caraka, data sawala, padha jayanya, maga bathanga.',
                        'speech_level' => 'krama_inggil',
                        'meaning' => 'Filosofi aksara Jawa.',
                    ],
                ],
            ],
        ];

        $compiled = $service->compile($payload, 'chemistry');
        $decodedHtml = html_entity_decode($compiled['html'], ENT_QUOTES, 'UTF-8');

        $this->assertStringContainsString('\\int_{0}^{1} x^2\\,dx', $decodedHtml);
        $this->assertStringContainsString('\\sum \\vec{F} = m \\cdot \\vec{a}', $decodedHtml);
        $this->assertStringContainsString('\\ce{H2SO4(aq) + 2NaOH(aq) -> Na2SO4(aq) + 2H2O(l)}', $decodedHtml);
        $this->assertStringContainsString('꧋ꦲꦤꦕꦫꦏꦣꦠꦱꦮꦭꦥꦝꦗꦪꦚꦩꦒꦧꦛꦔ꧉', $decodedHtml);
        $this->assertStringContainsString('Krama Inggil', $decodedHtml);
    }

    public function test_content_engine_strips_xss_scripts_and_unsafe_attributes(): void
    {
        $service = new ContentService();

        $malicious = '<script>alert("xss")</script><b onclick="evil()" style="color:red">Teks Aman</b> ꧋ꦲꦤꦕꦫꦏ꧉';
        $compiled = $service->compile($malicious, 'javanese');

        $this->assertStringNotContainsString('<script>', $compiled['html']);
        $this->assertStringNotContainsString('onclick=', $compiled['html']);
        $this->assertStringNotContainsString('style=', $compiled['html']);
        $this->assertStringContainsString('<b>Teks Aman</b>', $compiled['html']);
        $this->assertStringContainsString('꧋ꦲꦤꦕꦫꦏ꧉', $compiled['html']);
    }

    public function test_youtube_service_extracts_video_and_playlist_ids_accurately(): void
    {
        $yt = new YouTubeService();

        $res1 = $yt->parseUrl('https://www.youtube.com/watch?v=WUvTyaaNkzM&list=PLZHQObOWTQDMsr9K-rj53DwVRMYO3t5Yr');
        $this->assertSame('WUvTyaaNkzM', $res1['youtube_video_id']);
        $this->assertSame('PLZHQObOWTQDMsr9K-rj53DwVRMYO3t5Yr', $res1['playlist_id']);

        $res2 = $yt->parseUrl('https://youtu.be/kKKM8Y-u7ds');
        $this->assertSame('kKKM8Y-u7ds', $res2['youtube_video_id']);

        $this->expectException(InvalidArgumentException::class);
        $yt->parseUrl('https://example.com/not-a-youtube-link');
    }
}
