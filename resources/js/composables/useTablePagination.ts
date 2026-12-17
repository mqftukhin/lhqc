import { computed, ref, watch } from 'vue';

type Source<T> = { readonly value: readonly T[] } | (() => readonly T[]);

/**
 * Pagination sederhana untuk tabel: default 10 baris per halaman.
 * Mendukung ref, computed, atau getter sebagai sumber data.
 */
export function useTablePagination<T>(source: Source<T>, perPage = 10) {
    const getItems: () => readonly T[] =
        typeof source === 'function' ? source : () => source.value;

    const currentPage = ref(1);

    const totalPages = computed(() =>
        Math.max(1, Math.ceil(getItems().length / perPage)),
    );

    const paginated = computed(() => {
        const start = (currentPage.value - 1) * perPage;

        return getItems().slice(start, start + perPage);
    });

    const startData = computed(() =>
        getItems().length === 0 ? 0 : (currentPage.value - 1) * perPage + 1,
    );

    const endData = computed(() =>
        Math.min(currentPage.value * perPage, getItems().length),
    );

    function changePage(page: number) {
        if (page < 1 || page > totalPages.value) return;

        currentPage.value = page;
    }

    function resetPage() {
        currentPage.value = 1;
    }

    // Jika data menyusut (misalnya karena filter), jangan biarkan halaman
    // berada di luar jangkauan.
    watch(totalPages, (value) => {
        if (currentPage.value > value) currentPage.value = value;
    });

    return {
        currentPage,
        perPage,
        totalPages,
        paginated,
        startData,
        endData,
        changePage,
        resetPage,
    };
}
