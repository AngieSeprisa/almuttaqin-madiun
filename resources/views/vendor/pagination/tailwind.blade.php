@if ($paginator->total() > 0)
    @php
        $reqPerPage = strtolower(trim((string) request()->query('per_page', '')));
        $actualPerPage = (int) $paginator->perPage();
        if (in_array($reqPerPage, ['all', 'semua', '9999', '99999'], true) || $actualPerPage >= 1000) {
            $selectedPerPage = 'all';
        } elseif (in_array($reqPerPage, ['10', '25', '50'], true)) {
            $selectedPerPage = $reqPerPage;
        } elseif (in_array($actualPerPage, [10, 25, 50], true)) {
            $selectedPerPage = (string) $actualPerPage;
        } else {
            $selectedPerPage = '10';
        }
    @endphp
    <nav class="custom-pagination-nav" role="navigation" aria-label="Navigasi Halaman">
        <div class="pagination-info">
            <span>Menampilkan</span>
            <strong>{{ $paginator->firstItem() ?? 0 }}</strong>
            <span>–</span>
            <strong>{{ $paginator->lastItem() ?? 0 }}</strong>
            <span>dari</span>
            <strong>{{ $paginator->total() }}</strong>
            <span>data</span>
        </div>

        <div class="pagination-perpage-wrap">
            <div class="fi-ta-perpage">
                <span class="fi-ta-perpage-label">Per halaman</span>
                <select class="fi-ta-perpage-select js-server-perpage-select"
                        data-page-name="{{ $paginator->getPageName() }}"
                        aria-label="Per halaman">
                    <option value="10" {{ $selectedPerPage === '10' ? 'selected' : '' }}>10</option>
                    <option value="25" {{ $selectedPerPage === '25' ? 'selected' : '' }}>25</option>
                    <option value="50" {{ $selectedPerPage === '50' ? 'selected' : '' }}>50</option>
                    <option value="all" {{ $selectedPerPage === 'all' ? 'selected' : '' }}>Semua</option>
                </select>
            </div>
        </div>

        <div class="pagination-pages-wrap">
            @if ($paginator->hasPages())
                <ul class="pagination-list">
                    {{-- Tombol Sebelumnya --}}
                    @if ($paginator->onFirstPage())
                        <li class="pagination-item disabled" aria-disabled="true" aria-label="Sebelumnya">
                            <span class="pagination-link">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="15 18 9 12 15 6"></polyline>
                                </svg>
                            </span>
                        </li>
                    @else
                        <li class="pagination-item">
                            <a href="{{ $paginator->previousPageUrl() }}" class="pagination-link" rel="prev" aria-label="Sebelumnya">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="15 18 9 12 15 6"></polyline>
                                </svg>
                            </a>
                        </li>
                    @endif

                    {{-- Nomor Halaman --}}
                    @foreach ($elements as $element)
                        {{-- Separator Titik Tiga --}}
                        @if (is_string($element))
                            <li class="pagination-item disabled"><span class="pagination-link dots">{{ $element }}</span></li>
                        @endif

                        {{-- Array Halaman --}}
                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                @if ($page == $paginator->currentPage())
                                    <li class="pagination-item active" aria-current="page">
                                        <span class="pagination-link">{{ $page }}</span>
                                    </li>
                                @else
                                    <li class="pagination-item">
                                        <a href="{{ $url }}" class="pagination-link">{{ $page }}</a>
                                    </li>
                                @endif
                            @endforeach
                        @endif
                    @endforeach

                    {{-- Tombol Selanjutnya --}}
                    @if ($paginator->hasMorePages())
                        <li class="pagination-item">
                            <a href="{{ $paginator->nextPageUrl() }}" class="pagination-link" rel="next" aria-label="Selanjutnya">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="9 18 15 12 9 6"></polyline>
                                </svg>
                            </a>
                        </li>
                    @else
                        <li class="pagination-item disabled" aria-disabled="true" aria-label="Selanjutnya">
                            <span class="pagination-link">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="9 18 15 12 9 6"></polyline>
                                </svg>
                            </span>
                        </li>
                    @endif
                </ul>
            @endif
        </div>
    </nav>
@endif
