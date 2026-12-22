<?php

namespace Stepanenko3\LaravelPagination\Tests;

use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\Test;
use Stepanenko3\LaravelPagination\Pagination;

class PaginationTest extends TestCase
{
    #[Test]
    public function page_list_is_valid_for_every_page_of_every_size(): void
    {
        foreach (range(1, 60) as $lastPage) {
            foreach (range(1, $lastPage) as $current) {
                $pages = $this->make($lastPage * 10, 10, $current)->data();
                $numbers = array_values(array_filter($pages, 'is_int'));
                $context = "lastPage={$lastPage} current={$current}: " . json_encode($pages);

                $this->assertSame(1, $pages[0], $context);
                $this->assertSame($lastPage, end($pages), $context);
                $this->assertContains($current, $pages, $context);
                $this->assertSame($numbers, array_values(array_unique($numbers)), $context);
                $sorted = $numbers;
                sort($sorted);
                $this->assertSame($sorted, $numbers, $context);
                $this->assertLessThanOrEqual(9, count($pages), $context);

                foreach ($pages as $i => $page) {
                    if ($page === '...') {
                        // Dots must hide at least two pages, otherwise show the page itself.
                        $this->assertGreaterThan(2, $pages[$i + 1] - $pages[$i - 1], $context);
                    } elseif ($i > 0 && $pages[$i - 1] !== '...') {
                        $this->assertSame($pages[$i - 1] + 1, $page, $context);
                    }
                }
            }
        }
    }

    #[Test]
    public function it_builds_urls_elements_and_counters(): void
    {
        $paginator = $this->make(95, 10, 3);

        $this->assertSame(10, $paginator->lastPage());
        $this->assertSame(21, $paginator->start());
        $this->assertSame(30, $paginator->end());
        $this->assertSame(22, $paginator->progress());
        $this->assertSame('http://localhost/posts?page=2', $paginator->prevPageUrl());
        $this->assertSame('http://localhost/posts?page=4', $paginator->nextPageUrl());
        $this->assertSame('http://localhost/posts?page=10', $paginator->lastPageUrl());
        $this->assertTrue($paginator->elements()->firstWhere('page', 3)['active']);

        $array = $paginator->toArray();
        $this->assertSame(3, $array['currentPage']);
        $this->assertSame(95, $array['total']);
        $this->assertJson($paginator->toJson());
        $this->assertCount(count($paginator->elements()) + 2, $paginator->linkCollection());
    }

    #[Test]
    public function the_last_page_ends_at_the_total(): void
    {
        $paginator = $this->make(95, 10, 10);

        $this->assertSame(91, $paginator->start());
        $this->assertSame(95, $paginator->end());
        $this->assertSame(100, $paginator->progress());
        $this->assertFalse($paginator->hasMorePages());
        $this->assertSame(10, $paginator->nextPage());
    }

    #[Test]
    public function infinite_mode_wraps_around(): void
    {
        $this->assertSame(5, $this->make(50, 10, 1, ['infinite' => true])->prevPage());
        $this->assertSame(1, $this->make(50, 10, 5, ['infinite' => true])->nextPage());
    }

    #[Test]
    public function page_numbers_from_strings_are_integers(): void
    {
        $paginator = $this->make(100, 10, '4');

        $this->assertSame(4, $paginator->currentPage());
        $this->assertTrue($paginator->elements()->firstWhere('page', 4)['active']);
    }

    #[Test]
    public function out_of_range_pages_are_clamped(): void
    {
        $this->assertSame(1, $this->make(100, 10, -3)->currentPage());
        $this->assertSame(10, $this->make(100, 10, 99)->currentPage());
        $this->assertSame(1, $this->make(100, 10, 'abc')->currentPage());
    }

    #[Test]
    public function empty_results(): void
    {
        $paginator = $this->make(0, 10, 1);

        $this->assertSame(1, $paginator->lastPage());
        $this->assertSame([1], $paginator->data());
        $this->assertSame(0, $paginator->start());
        $this->assertSame(0, $paginator->end());
        $this->assertSame(100, $paginator->progress());
    }

    #[Test]
    public function it_reads_the_page_from_the_request(): void
    {
        $this->app->instance('request', Request::create('/posts?page=3'));
        Paginator::currentPageResolver(fn ($pageName) => (int) request($pageName));

        $this->assertSame(3, $this->make(100, 10, null)->currentPage());
    }

    #[Test]
    public function it_renders_with_a_view(): void
    {
        $this->app['view']->addNamespace('test', __DIR__ . '/views');

        $html = (string) $this->make(100, 10, 2)->links('test::pagination');

        $this->assertStringContainsString('<a href="http://localhost/posts?page=3">3</a>', $html);
        $this->assertStringContainsString('<span>2</span>', $html);
    }

    private function make(int $total, int $perPage, $page, array $options = []): Pagination
    {
        return new Pagination(range(1, max(0, min($perPage, $total))), $total, $perPage, $page, $options + ['path' => 'http://localhost/posts']);
    }
}
