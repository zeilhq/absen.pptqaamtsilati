<script setup lang="ts">
import { usePeriod } from '@/composables/usePeriod';

const { period, years, months, setMode, setMonth, setYear } = usePeriod();
</script>

<template>
    <div class="flex flex-wrap items-center gap-2">
        <div class="seg" role="tablist" aria-label="Mode periode">
            <button
                type="button"
                role="tab"
                class="seg-btn"
                :class="{ 'seg-btn-active': period.mode === 'monthly' }"
                :aria-selected="period.mode === 'monthly'"
                @click="setMode('monthly')"
            >
                Bulanan
            </button>
            <button
                type="button"
                role="tab"
                class="seg-btn"
                :class="{ 'seg-btn-active': period.mode === 'yearly' }"
                :aria-selected="period.mode === 'yearly'"
                @click="setMode('yearly')"
            >
                Tahunan
            </button>
        </div>

        <select
            v-if="period.mode === 'monthly'"
            class="select !w-auto !py-1.5 text-xs sm:text-sm"
            :value="period.month"
            aria-label="Bulan"
            @change="setMonth(Number(($event.target as HTMLSelectElement).value))"
        >
            <option v-for="(name, index) in months" :key="name" :value="index + 1">{{ name }}</option>
        </select>

        <select
            class="select !w-auto !py-1.5 text-xs sm:text-sm"
            :value="period.year"
            aria-label="Tahun"
            @change="setYear(Number(($event.target as HTMLSelectElement).value))"
        >
            <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
        </select>
    </div>
</template>
