<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AutocompleteSelect from '@/components/ui/autocomplete/AutocompleteSelect.vue';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table';
import Pagination from '@/components/Pagination.vue';
import { router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { ChevronDown, ChevronUp, Search, X } from 'lucide-vue-next';

interface Column {
  key: string;
  label: string;
  sortable?: boolean;
  searchable?: boolean;
  align?: 'left' | 'center' | 'right';
}

interface Filter {
  type: string;
  column: string;
  options: Record<string, string>;
  route: string;
  labelField: string;
  valueField: string;
  placeholder: string;
  value: any;
}

interface DataTableResponse {
  rows: any[];
  columns: Column[];
  meta: {
    page: number;
    perPage: number;
    total: number;
    from: number;
    to: number;
  };
  sort: {
    sortBy: string | null;
    sortDirection: 'asc' | 'desc' | null;
  };
  search: string | null;
  filters: Record<string, Filter>;
}

interface Props {
  table: DataTableResponse;
  perPageOptions?: number[];
}

const props = withDefaults(defineProps<Props>(), {
  perPageOptions: () => [10, 15, 25, 50, 100],
});

// State
const search = ref(props.table.search ?? '');
const perPage = ref(props.table.meta.perPage);
const sortBy = ref(props.table.sort.sortBy);
const sortDirection = ref(props.table.sort.sortDirection);
const localFilters = ref<Record<string, any>>(initializeFilters());

// Computed
const rows = computed(() => props.table.rows);
const columns = computed(() => props.table.columns);
const meta = computed(() => props.table.meta);

const links = computed(() => {
  const { page, perPage, total } = meta.value;
  const lastPage = Math.ceil(total / perPage);

  return Array.from({ length: lastPage }, (_, i) => {
    const pageNum = i + 1;
    return {
      url: pageNum === page ? undefined : buildUrl({ page: pageNum }),
      label: String(pageNum),
      active: pageNum === page,
    };
  });
});

const activeFilters = computed(() => {
  const filters: string[] = [];
  if (search.value) filters.push(`Search: "${search.value}"`);

  Object.entries(localFilters.value).forEach(([key, value]) => {
    if (hasValue(value)) {
      const filterConfig = props.table.filters[key];
      const filterLabel = filterConfig?.options?.[value] || value;
      filters.push(`${key}: ${filterLabel}`);
    }
  });

  return filters;
});

// Methods
function initializeFilters(): Record<string, any> {
  const filters: Record<string, any> = {};
  Object.keys(props.table.filters).forEach(key => {
    filters[key] = props.table.filters[key]?.value ?? null;
  });
  return filters;
}

function hasValue(value: any): boolean {
  return value !== null && value !== undefined && value !== '';
}

function buildQuery(params: Record<string, any> = {}): Record<string, any> {
  const query: Record<string, any> = {
    ...params,
  };

  if (hasValue(search.value)) query.search = search.value;
  if (hasValue(sortBy.value)) query.sortBy = sortBy.value;
  if (hasValue(sortDirection.value)) query.sortDirection = sortDirection.value;
  if (perPage.value !== props.table.meta.perPage) query.perPage = perPage.value;

  Object.entries(localFilters.value).forEach(([key, value]) => {
    if (hasValue(value)) {
      query[`filters[${key}]`] = value;
    }
  });

  return query;
}

function buildUrl(params: Record<string, any> = {}): string {
  const query = buildQuery(params);
  const queryString = new URLSearchParams(query as any).toString();
  return queryString ? `${window.location.pathname}?${queryString}` : window.location.pathname;
}

function updateTable(params: Record<string, any> = {}): void {
  router.get(window.location.pathname, buildQuery(params), {
    preserveState: true,
    replace: true,
  });
}

function handleSort(column: Column): void {
  if (!column.sortable) return;

  if (sortBy.value === column.key) {
    if (sortDirection.value === 'desc') {
      sortDirection.value = 'asc';
    } else {
      sortDirection.value = 'desc';
    }
  } else {
    sortBy.value = column.key;
    sortDirection.value = 'desc';
  }

  updateTable({ page: 1 });
}

function clearFilters(): void {
  search.value = '';
  Object.keys(localFilters.value).forEach(key => {
    localFilters.value[key] = null;
  });
  updateTable({ page: 1 });
}

function removeFilter(filterKey: string): void {
  if (filterKey.toLowerCase() === 'search') {
    search.value = '';
  } else {
    localFilters.value[filterKey] = null;
  }
  updateTable({ page: 1 });
}

// Watchers
let searchTimeout: number;
watch(search, () => {
  clearTimeout(searchTimeout);
  searchTimeout = window.setTimeout(() => {
    updateTable({ page: 1 });
  }, 300);
});

watch(perPage, () => {
  updateTable({ page: 1 });
});

// Watch autocomplete filters for changes
watch(localFilters, (newFilters, oldFilters) => {
  Object.entries(newFilters).forEach(([key, value]) => {
    const filterConfig = props.table.filters[key];
    if (filterConfig?.type === 'autocomplete' && value !== oldFilters[key]) {
      updateTable({ page: 1 });
    }
  });
}, { deep: true });
</script>

<template>
  <div class="space-y-4">
    <!-- Filters -->
    <div class="flex flex-wrap gap-4">
      <div class="relative flex-1 min-w-64">
        <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
        <Input
          v-model="search"
          type="text"
          placeholder="Search..."
          class="pl-9"
        />
        <button
          v-if="search"
          @click="search = ''"
          class="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground"
        >
          <X class="h-4 w-4" />
        </button>
      </div>

      <div v-for="(filter, key) in props.table.filters" :key="key" class="flex items-center gap-2">
        <!-- Select Filter -->
        <Select v-if="filter.type === 'select'" v-model="localFilters[key]" @update:model-value="() => updateTable({ page: 1 })">
          <SelectTrigger class="w-48">
            <SelectValue :placeholder="filter.placeholder || `Filter by ${key}`" />
          </SelectTrigger>
          <SelectContent>
            <SelectItem :value="null">All</SelectItem>
            <SelectItem v-for="(label, value) in filter.options" :key="value" :value="value">
              {{ label }}
            </SelectItem>
          </SelectContent>
        </Select>

        <!-- Autocomplete Filter -->
        <AutocompleteSelect
          v-else-if="filter.type === 'autocomplete'"
          v-model="localFilters[key]"
          @update:model-value="() => updateTable({ page: 1 })"
          :route="filter.route"
          :label-field="filter.labelField"
          :value-field="filter.valueField"
          :placeholder="filter.placeholder"
          class="w-48"
        />
      </div>

      <slot name="filters" :filters="localFilters" :update-filters="updateTable" />

      <Select v-model="perPage" @update:model-value="() => updateTable({ page: 1 })">
        <SelectTrigger class="w-32">
          <SelectValue />
        </SelectTrigger>
        <SelectContent>
          <SelectItem v-for="option in perPageOptions" :key="option" :value="option">
            {{ option }} per page
          </SelectItem>
        </SelectContent>
      </Select>
    </div>

    <!-- Active Filters -->
    <div v-if="activeFilters.length > 0" class="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
      <div class="flex flex-wrap gap-2">
        <span
          v-for="filter in activeFilters"
          :key="filter"
          class="rounded-full border border-border px-3 py-1 text-xs uppercase tracking-wide cursor-pointer hover:bg-muted"
          @click="removeFilter(filter.split(':')[0].trim())"
        >
          {{ filter }}
          <X class="inline ml-1 h-3 w-3" />
        </span>
      </div>
      <Button variant="ghost" size="sm" @click="clearFilters">
        Clear all
      </Button>
    </div>

    <!-- Table -->
    <div class="rounded-xl border border-border/60 bg-card shadow-sm">
      <Table>
        <TableHeader>
          <TableRow>
            <TableHead
              v-for="column in columns"
              :key="column.key"
              :class="[
                column.sortable ? 'cursor-pointer hover:bg-muted/50' : '',
                column.align === 'center' ? 'text-center' : '',
                column.align === 'right' ? 'text-right' : '',
              ]"
              @click="handleSort(column)"
            >
              <div class="flex items-center gap-1" :class="column.align === 'center' ? 'justify-center' : column.align === 'right' ? 'justify-end' : ''">
                {{ column.label }}
                <div v-if="column.sortable" class="flex flex-col">
                  <ChevronUp
                    class="h-3 w-3"
                    :class="sortBy === column.key && sortDirection === 'asc' ? 'text-foreground' : 'text-muted-foreground opacity-30'"
                  />
                  <ChevronDown
                    class="h-3 w-3 -mt-2"
                    :class="sortBy === column.key && sortDirection === 'desc' ? 'text-foreground' : 'text-muted-foreground opacity-30'"
                  />
                </div>
              </div>
            </TableHead>
            <TableHead v-if="$slots.actions" class="text-right">Actions</TableHead>
          </TableRow>
        </TableHeader>
        <TableBody>
          <slot v-if="rows.length > 0" name="body" :rows="rows" :columns="columns">
            <TableRow v-for="row in rows" :key="row.id || JSON.stringify(row)">
              <TableCell
                v-for="column in columns"
                :key="column.key"
                :class="[
                  column.align === 'center' ? 'text-center' : '',
                  column.align === 'right' ? 'text-right' : '',
                ]"
              >
                <slot :name="`cell-${column.key}`" :row="row" :value="row[column.key]" :column="column">
                  {{ row[column.key] }}
                </slot>
              </TableCell>
              <TableCell v-if="$slots.actions" class="text-right">
                <slot name="actions" :row="row" />
              </TableCell>
            </TableRow>
          </slot>

          <slot v-else name="empty">
            <TableRow>
              <TableCell :colspan="columns.length + ($slots.actions ? 1 : 0)">
                <div class="flex flex-col items-center justify-center gap-2 py-14 text-center text-sm text-muted-foreground">
                  <p>No results found for the current filters.</p>
                  <Button v-if="activeFilters.length > 0" variant="outline" size="sm" @click="clearFilters">
                    Clear filters
                  </Button>
                </div>
              </TableCell>
            </TableRow>
          </slot>
        </TableBody>
      </Table>
    </div>

    <!-- Pagination -->
    <div v-if="rows.length > 0" class="flex flex-wrap items-center justify-between gap-4 text-sm text-muted-foreground">
      <p>Showing {{ meta.from }}–{{ meta.to }} of {{ meta.total }} results</p>
      <Pagination :links="links" />
    </div>
  </div>
</template>
