(function () {
    'use strict';

    /** Zweck: Kapselt die vom Server gelieferten, gecachten regionalen Ferien- und Feiertagsdaten für die Darstellung. */
    const GERMAN_SUBDIVISIONS = {
        'DE-BW': 'Baden-Württemberg', 'DE-BY': 'Bayern', 'DE-BE': 'Berlin', 'DE-BB': 'Brandenburg',
        'DE-HB': 'Bremen', 'DE-HH': 'Hamburg', 'DE-HE': 'Hessen', 'DE-MV': 'Mecklenburg-Vorpommern',
        'DE-NI': 'Niedersachsen', 'DE-NW': 'Nordrhein-Westfalen', 'DE-RP': 'Rheinland-Pfalz', 'DE-SL': 'Saarland',
        'DE-SN': 'Sachsen', 'DE-ST': 'Sachsen-Anhalt', 'DE-SH': 'Schleswig-Holstein', 'DE-TH': 'Thüringen',
    };

    class HolidayCalendar {
        constructor(payload = {}) {
            this.replace(payload);
        }

        replace(payload = {}) {
            this.payload = {
                year: Number(payload.year) || null,
                fetchedAt: typeof payload.fetchedAt === 'string' ? payload.fetchedAt : null,
                cacheStatus: typeof payload.cacheStatus === 'string' ? payload.cacheStatus : 'unavailable',
                context: {
                    timezone: typeof payload.context?.timezone === 'string' ? payload.context.timezone : null,
                    countryCode: typeof payload.context?.countryCode === 'string' ? payload.context.countryCode : null,
                    subdivisionCode: typeof payload.context?.subdivisionCode === 'string' ? payload.context.subdivisionCode : null,
                },
                source: {
                    name: typeof payload.source?.name === 'string' ? payload.source.name : 'OpenHolidays API',
                    url: typeof payload.source?.url === 'string' ? payload.source.url : 'https://www.openholidaysapi.org/',
                    license: typeof payload.source?.license === 'string' ? payload.source.license : 'ODbL',
                },
                schoolHolidays: this.periods(payload.schoolHolidays),
                publicHolidays: this.periods(payload.publicHolidays),
            };
        }

        regionName() {
            const code = this.payload.context?.subdivisionCode;
            if (!code) return '';
            return GERMAN_SUBDIVISIONS[code] || code;
        }

        schoolHolidayName(date) {
            return this.name(this.payload.schoolHolidays, date);
        }

        publicHolidayName(date) {
            return this.name(this.payload.publicHolidays, date);
        }

        toArray() {
            return {
                ...this.payload,
                context: { ...this.payload.context },
                source: { ...this.payload.source },
                schoolHolidays: this.payload.schoolHolidays.map(period => ({ ...period })),
                publicHolidays: this.payload.publicHolidays.map(period => ({ ...period })),
            };
        }

        periods(value) {
            if (!Array.isArray(value)) return [];
            return value.filter(period => period
                && typeof period.name === 'string'
                && /^\d{4}-\d{2}-\d{2}$/.test(period.startDate)
                && /^\d{4}-\d{2}-\d{2}$/.test(period.endDate)
                && period.startDate <= period.endDate
            ).map(period => ({ name: period.name, startDate: period.startDate, endDate: period.endDate }));
        }

        name(periods, date) {
            const value = String(date);
            return periods.find(period => value >= period.startDate && value <= period.endDate)?.name || '';
        }
    }

    window.FlzUrlaub = window.FlzUrlaub || {};
    window.FlzUrlaub.models = window.FlzUrlaub.models || {};
    window.FlzUrlaub.models.HolidayCalendar = HolidayCalendar;
}());
