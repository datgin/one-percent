<?php

namespace App\Services;

use fivefilters\Readability\Readability;
use fivefilters\Readability\Configuration;

class ArticleExtractorService
{
    /**
     * Lấy bài viết từ URL
     *
     * @param string $url
     * @return array
     * @throws \Exception
     */
    public function extract(string $url): array
    {
        // Lấy HTML gốc
        try {
            $html = file_get_contents($url);
        } catch (\Exception $e) {
            throw new \Exception('Không thể lấy nội dung: ' . $e->getMessage());
        }

        // Xử lý tất cả ảnh lazy-load thành src
        $html = preg_replace_callback('/<img[^>]+>/i', function ($matches) {
            $imgTag = $matches[0];

            // Kiểm tra và thay data-original > src
            if (preg_match('/data-original=["\']([^"\']+)["\']/', $imgTag, $m)) {
                $imgTag = preg_replace('/src=["\'][^"\']*["\']/', 'src="' . $m[1] . '"', $imgTag);
                if (!preg_match('/src=["\']/', $imgTag)) {
                    $imgTag = str_replace('<img', '<img src="' . $m[1] . '"', $imgTag);
                }
            } elseif (preg_match('/data-src=["\']([^"\']+)["\']/', $imgTag, $m)) {
                $imgTag = preg_replace('/src=["\'][^"\']*["\']/', 'src="' . $m[1] . '"', $imgTag);
                if (!preg_match('/src=["\']/', $imgTag)) {
                    $imgTag = str_replace('<img', '<img src="' . $m[1] . '"', $imgTag);
                }
            } elseif (preg_match('/data-lazy=["\']([^"\']+)["\']/', $imgTag, $m)) {
                $imgTag = preg_replace('/src=["\'][^"\']*["\']/', 'src="' . $m[1] . '"', $imgTag);
                if (!preg_match('/src=["\']/', $imgTag)) {
                    $imgTag = str_replace('<img', '<img src="' . $m[1] . '"', $imgTag);
                }
            }

            return $imgTag;
        }, $html);

        // Cấu hình Readability
        $config = new Configuration();
        $config->setFixRelativeURLs(true);
        $config->setOriginalURL($url);

        $readability = new Readability($config);

        try {
            $readability->parse($html);
        } catch (\Exception $e) {
            throw new \Exception('Không thể phân tích bài viết: ' . $e->getMessage());
        }

        // Lấy content và loại bỏ placeholder SVG nếu còn
        $content = preg_replace('/<img[^>]+src=["\']data:image\/svg\+xml[^"\']*["\'][^>]*>/i', '', $readability->getContent());

        return [
            'title'   => $readability->getTitle(),
            'author'  => $readability->getAuthor(),
            'content' => $content,
        ];
    }
}
