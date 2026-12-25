// New bill: the name picks the category, until someone picks it themselves.

const plain = (t) => String(t).toLocaleLowerCase('el').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/ς/g, 'σ');

// What people write → words found in the category that fits.
const KNOWN = [
    [/netflix|spotify|disney|youtube|icloud|hbo|prime|playstation|xbox|adobe|chatgpt|claude/, ['συνδρομ', 'subscri', 'ψυχαγωγ', 'entertain']],
    [/δεη|ρευμα|ηλεκτρ|ηρων|protergia|zenith|electric|power/, ['ρευμα', 'ηλεκτρ', 'electric', 'ενεργ', 'energy', 'utilit']],
    [/αεριο|gas/, ['αεριο', 'gas', 'ενεργ', 'energy', 'utilit']],
    [/ευδαπ|ευαθ|δευα|νερο|water/, ['νερο', 'υδρ', 'water', 'utilit']],
    [/ενοικ|rent/, ['ενοικ', 'rent', 'σπιτ', 'στεγ', 'hous', 'home']],
    [/κοινοχρ/, ['κοινοχρ', 'σπιτ', 'στεγ', 'hous', 'home']],
    [/cosmote|vodafone|nova|κινητ|internet|τηλεφ|wifi|phone|mobile/, ['κινητ', 'τηλεφ', 'internet', 'phone', 'telecom', 'επικοιν']],
    [/ασφαλ|insur/, ['ασφαλ', 'insur']],
    [/τελη|κτεο|διοδια|tolls/, ['τελη', 'οχημ', 'αυτοκιν', 'car', 'vehicle', 'μεταφ']],
    [/δανει|loan|mortgage/, ['δανει', 'loan', 'mortgage', 'τραπ']],
    [/visa|mastercard|πιστωτ|καρτα/, ['πιστωτ', 'καρτ', 'credit', 'τραπ']],
    [/ενφια|εφκα|εφορια|φορο|tax/, ['φορο', 'tax']],
    [/γυμναστ|gym/, ['γυμναστ', 'gym', 'υγει', 'health']],
    [/φροντιστ|σχολ|school|διδακτρ/, ['εκπαιδ', 'σχολ', 'educat']],
];

window.billForm = (start) => ({
    ...start,
    get icon() {
        return this.categories.find((c) => c.id === this.categoryId)?.icon ?? 'receipt';
    },
    get offered() {
        return this.categoryId
            ? this.providers.filter((p) => !p.category_ids?.length || p.category_ids.map(String).includes(this.categoryId))
            : this.providers;
    },
    guess(name) {
        if (this.chosen) return;
        const typed = plain(name);
        if (typed.length < 3) { this.categoryId = ''; return; }
        const names = this.categories.map((c) => [c.id, plain(c.name)]);
        let found = names.find(([, n]) => n.length > 3 && typed.includes(n))?.[0];
        for (const [words, stems] of KNOWN) {
            if (found) break;
            if (words.test(typed)) for (const stem of stems) found ??= names.find(([, n]) => n.includes(stem))?.[0];
        }
        this.categoryId = found ?? '';
    },
});
