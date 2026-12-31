<?php

/*
 * This file is part of huseyinfiliz/sort-changer.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace HuseyinFiliz\SortChanger\Middleware;

use HuseyinFiliz\SortChanger\DefaultSortResolver;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * When "Keep stickied discussions on top" is disabled, inject the configured sort
 * directly into the query parameters so core treats the sort as explicit
 * ($sortIsDefault = false) and skips sticky pinning on both SSR and API requests.
 */
class InjectUnpinnedDefaultSort implements MiddlewareInterface
{
    public function __construct(
        protected DefaultSortResolver $resolver
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ($this->resolver->shouldPinStickies() || $request->getMethod() !== 'GET') {
            return $handler->handle($request);
        }

        if (trim($request->getUri()->getPath(), '/') !== 'discussions') {
            return $handler->handle($request);
        }

        $query = $request->getQueryParams();

        if (isset($query['sort']) && $query['sort'] !== '') {
            return $handler->handle($request);
        }

        $filters = is_array($query['filter'] ?? null) ? $query['filter'] : [];

        if (! $this->resolver->shouldApplyToFilters($filters)) {
            return $handler->handle($request);
        }

        $apiSort = $this->resolver->getUnpinnedApiSort();

        if ($apiSort !== null) {
            $query['sort'] = $apiSort;
            $request = $request->withQueryParams($query);
        }

        return $handler->handle($request);
    }
}
