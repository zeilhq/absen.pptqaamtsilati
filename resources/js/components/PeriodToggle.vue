<script setup lang="ts">
import { usePeriod } from '@/composables/usePeriod';

const { period, years, months, setMode, setMonth, setYear } = usePeriod();
</script>

<template>
    <div class="flex shrink-0 items-center gap-1.5">
        <div class="seg h-[40px] items-center" role="tablist" aria-label="Mode periode">
            <button
                type="button"
                role="tab"
                class="seg-btn h-[30px] leading-none"
                :class="{ 'seg-btn-active': period.mode === 'monthly' }"
                :aria-selected="period.mode === 'monthly'"
                @click="setMode('monthly')"
            >
                Bulanan
            </button>
            <button
                type="button"
                role="tab"
                class="seg-btn h-[30px] leading-none"
                :class="{ 'seg-btn-active': period.mode === 'yearly' }"
                :aria-selected="period.mode === 'yearly'"
                @click="setMode('yearly')"
            >
                Tahunan
            </button>
        </div>

        <select
            v-if="period.mode === 'monthly'"
            class="select h-[40px] !w-auto !rounded-[10px] !py-0 text-xs font-semibold sm:text-[13px]"
            :value="period.month"
            aria-label="Bulan"
            @change="setMonth(Number(($event.target as HTMLSelectElement).value))"
        >
            <option v-for="(name, index) in months" :key="name" :value="index + 1">{{ name }}</option>
        </select>

        <select
            class="select h-[40px] !w-auto !rounded-[10px] !py-0 text-xs font-semibold sm:text-[13px]"
            :value="period.year"
            aria-label="Tahun"
            @change="setYear(Number(($event.target as HTMLSelectElement).value))"
        >
            <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
        </select>
    </div>
</template>
