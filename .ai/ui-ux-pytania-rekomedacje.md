# Pytania i rekomendacje UI/UX - Asystent Gier Liczbowych

## Analiza architektury hybrydowej (Laravel Blade + Alpine.js)

### <pytania>

**1. W jaki sposób zaprezentować użytkownikowi, że system "myśli" podczas analizy snu przez AI (czas oczekiwania 2-3 sekundy)?**

**Rekomendacja:** Należy użyć komponentu Alpine.js z animowanym loaderem i zmieniającymi się komunikatami tekstowymi (np. "Analiza symboli...", "Konsultacja z modelem ML...", "Interpretacja snu..."), aby ukryć czas oczekiwania na response z backendu. Loader powinien być umieszczony w miejscu, gdzie pojawią się wyniki (inline replacement), a nie jako overlay, aby użytkownik zachował kontekst formularza. Skeleton screens dla trzech koszyków (Core/Shadow/Astro) dadzą wrażenie natychmiastowej reakcji systemu.

---

**2. Jak zaprojektować pole tekstowe "Opisz swój sen" w kontekście minimalnej długości 10 znaków i maksymalnej 500 znaków?**

**Rekomendacja:** Textarea o wysokości 4-5 linii na mobile i 6-8 na desktop z dynamicznym licznikiem znaków w prawym dolnym rogu (format: "45/500"). Walidacja frontendowa Alpine.js powinna aktywować się on-blur i wyświetlać helper text pod polem: "Min. 10 znaków" (szary, gdy nieaktywne) → "Zbyt krótki opis" (czerwony, gdy < 10) → "Świetnie!" (zielony, gdy >= 10). Placeholder: "Przykład: Śniłem, że latałem nad górami i widziałem złote liczby na niebie...". Brak auto-resize, aby zachować stabilny layout.

---

**3. Jak hierarchizować informacje na Karcie Wyniku dla pojedynczego koszyka - co jest ważniejsze: same liczby czy uzasadnienie strategii?**

**Rekomendacja:** Priorytet wizualny: (1) Liczby w formie dużych "kul" (podobnie jak w totolotku), (2) Confidence score dla CORE (badge z ikoną %), (3) Uzasadnienie jako collapsible section "Dlaczego te liczby?" z ikoną chevron-down. Na mobile kule muszą być wystarczająco duże do dotykowej interakcji (min. 44px średnicy), ułożone w 2 rzędach po 3 i 2 liczby. Uzasadnienie domyślnie zwinięte, aby nie dominowało nad liczbami - użytkownik przychodzi po liczby, nie po eseistykę.

---

**4. Tabs vs Stacked Cards - jak zaprezentować trzy koszyki (Core 20%, Shadow 30%, Astro 50%) na mobile?**

**Rekomendacja:** Na mobile: Stacked Cards z sticky header pokazującym aktualnie widoczny koszyk (Alpine.js Intersection Observer). Każda karta to pełnoekranowa sekcja z kolorowym accentem: Core (niebieski), Shadow (fioletowy), Astro (złoty). Smooth scroll między koszykami z navigation dots na dole ekranu. Na desktop: Horizontal Tabs z Tailwind, gdzie każda zakładka pokazuje % budżetu i liczbę kuponów (np. "CORE • 20% • 4 kupony"). Tabs są lepsze na desktop (wzrokowa ekonomia), cards na mobile (scroll to naturalne, tapping tabs jest trudne przy 3+ opcjach).

---

**5. Jak zaimplementować nawigację mobilną w kontekście 4-5 głównych widoków (Generator, Historia, Statystyki, Profil, Losowania)?**

**Rekomendacja:** Bottom Navigation Bar (fixed position) z 4 ikonami: Home/Generator (gwiazda), Historia (lista), Statystyki (wykres słupkowy), Profil (avatar). Pięty widok "Losowania" umieścić jako link w sekcji Statystyki lub jako floating action button na stronie głównej. Bottom bar jest standardem w PWA i mobile-first apps (łatwy dostęp kciukiem). Aktywna ikona z kolorem accentu + label, nieaktywne ikony w szarości. Na desktop: Top Navigation z poziomym menu + logo po lewej i avatar+wyloguj po prawej.

---

**6. W jaki sposób wizualizować "Liczbę Drogi Życia" i dane astrologiczne w sekcji ASTRO bez przeciążania interfejsu?**

**Rekomendacja:** Minimalistyczny badge nad pierwszym kuponem koszyka ASTRO: "✨ Twoja Liczba: 7 • ♉ Byk". Dane te są static (nie zmieniają się między sesjami), więc nie potrzebują dużej ekspozycji. Tooltip/popover (Alpine.js x-show) po kliknięciu w badge z krótkim wyjaśnieniem: "Liczba Drogi Życia obliczana z daty urodzenia wskazuje dominujące wibracje numerologiczne. Znak zodiaku: szczęśliwe liczby dla Byka to 7, 14, 28...". Brak skomplikowanych wykresów czy diagramów astrologicznych - to narzędzie praktyczne, nie edukacyjne.

---

**7. Jak zarządzać walidacją formularza (sen + budżet) - frontendowa (Alpine.js) vs backendowa (Laravel)?**

**Rekomendacja:** Hybrydowa strategia: Alpine.js dla instant feedback (walidacja formatu, zakresy min/max, pusty sen gdy budżet > 0), Laravel dla walidacji biznesowej (sprawdzenie czy data losowania jest w przyszłości, rate limiting, weryfikacja sesji użytkownika). Formularz Alpine.js blokuje submit do czasu spełnienia wymogów frontendu (disabled button z opacity-50). Po wysłaniu, errory z Laravel 422 (JSON) mapowane przez Alpine na konkretne pola z bordorem czerwonym i helper text. Unikać duplikacji komunikatów - jeśli backend zwrócił błąd, frontend powinien go wyświetlić 1:1.

---

**8. W jaki sposób wyświetlać historyczne trafienia w widoku szczegółów sesji - jak wizualnie wyróżnić trafione liczby?**

**Rekomendacja:** Kule z liczbami kuponów mają 3 stany: (1) Neutralne (szare, status pending), (2) Nietrafione (czerwone, status lost), (3) Trafione (zielone z checkmark, status hit_3/4/5). W nagłówku kuponu badge z statusem: "🎯 3/5" (złoty), "🎯 4/5" (pomarańczowy), "💎 5/5" (tęczowy gradient - bardzo rzadkie!). Pod kuponem kompaktowy rząd z wynikami losowania dla porównania: "Losowanie: [12][23][33][67][80]" gdzie trafione liczby są pogrubione i zielone. Użytkownik widzi od razu "ah, miałem 12, 23, 67 - brakowało mi 33 zamiast 45!".

---

**9. Jak obsłużyć UX procesu logowania przez Google i onboarding z uzupełnianiem daty urodzenia?**

**Rekomendacja:** Landing page z hero section: "Inteligentny asystent liczb loteryjnych" + duży przycisk "Zaloguj się przez Google" (oficjalne style Google). Po OAuth callback: redirect do `/onboarding` jeśli `birth_date IS NULL`. Onboarding to single-step form: "Kiedy się urodziłeś?" (date picker z Tailwind Datepicker lub native input type="date"), podpis: "Potrzebujemy tej daty do obliczeń numerologicznych (strategia ASTRO)". Submit → middleware verified.birthdate przepuszcza do głównego dashboardu. Toast notification: "Witaj, [Imię]! Twoja Liczba Drogi Życia to 7 ✨". Użytkownik ma kontekst, czemu podaje datę - nie czuje się śledzony.

---

**10. Jak zaprojektować obsługę błędów API (fallback Gemini, 503 ML service) z perspektywy użytkownika, aby nie czuł się "porzucony"?**

**Rekomendacja:** Toast notification system (Alpine.js component, fixed top-right, auto-dismiss po 5s) z 3 poziomami: (1) Success (zielony) - "Strategia wygenerowana!", (2) Warning (żółty) - "Interpretacja snu niedostępna, użyto analizy ML" (z ikoną ⚠️ i linkiem "Dowiedz się więcej"), (3) Error (czerwony) - "Serwis chwilowo niedostępny, spróbuj za chwilę" (z przyciskiem "Spróbuj ponownie"). Przy fallbacku Gemini system generuje wyniki bez przerywania flow - użytkownik dostaje kupony CORE z top-5 ML, a w sekcji "Dlaczego te liczby?" jest komunikat: "Analiza oparta na czystych danych statystycznych (interpretacja snu chwilowo niedostępna)". Użytkownik nie jest blokowany, aplikacja działa degraded, ale działa.

---

</pytania>

## Podsumowanie kluczowych decyzji architektonicznych

### Komponenty UI do implementacji (Blade + Alpine.js)

1. **DreamForm.blade.php** - Formularz z textarea i budżetem (Alpine.js walidacja)
2. **LoadingAnimation.blade.php** - Skeleton screens dla 3 koszyków
3. **BasketCard.blade.php** - Komponent pojedynczego koszyka z kuponami
4. **NumberBall.blade.php** - "Kula" z pojedynczą liczbą (reusable)
5. **ToastNotification.blade.php** - System powiadomień (Alpine.js x-show)
6. **BottomNav.blade.php** - Nawigacja mobilna (conditional: mobile only)
7. **SessionHistoryCard.blade.php** - Karta w liście historii
8. **CouponDetail.blade.php** - Widok szczegółowy kuponu z trafieniami

### Responsywność (Mobile First)

- **Breakpoints Tailwind:** sm:640px, md:768px, lg:1024px
- **Krytyczne: mobile < 375px musi działać** (iPhone SE)
- **Font size:** min 16px (unikamy zoom na iOS przy focus inputów)
- **Touch targets:** min 44x44px (Apple HIG)
- **Bottom Nav na mobile:** fixed bottom-0, padding-bottom dla iOS safe area

### Interakcja Alpine.js ↔ API

```javascript
// Przykład: Zapisywanie sesji (Alpine component)
Alpine.data('sessionGenerator', () => ({
    loading: false,
    result: null,
    error: null,

    async generateSession() {
        this.loading = true;
        this.error = null;

        try {
            const response = await fetch('/api/sessions', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    dream_text: this.dreamText,
                    budget: this.budget,
                    target_draw_date: this.targetDate,
                    target_time_slot: this.timeSlot
                })
            });

            if (!response.ok) {
                const error = await response.json();
                this.error = error.message;
                return;
            }

            this.result = await response.json();
        } catch (e) {
            this.error = 'Wystąpił błąd połączenia. Spróbuj ponownie.';
        } finally {
            this.loading = false;
        }
    }
}));
```

### Paleta kolorów (sugestia)

- **Core (ML):** Blue-600 (#2563eb) - zaufanie, technologia
- **Shadow (anomalie):** Purple-600 (#9333ea) - tajemnica, kontrast
- **Astro (numerologia):** Amber-500 (#f59e0b) - złoto, duchowość
- **Success:** Green-500 (#22c55e)
- **Warning:** Yellow-500 (#eab308)
- **Error:** Red-500 (#ef4444)
- **Neutrals:** Gray-50 do Gray-900

### Accessibility (WCAG 2.1 Level AA)

- **Kontrast:** min 4.5:1 dla tekstów, 3:1 dla UI components
- **Keyboard navigation:** wszystkie interaktywne elementy dostępne przez Tab
- **Screen readers:** semantic HTML (header, nav, main, article), aria-labels dla ikon
- **Focus states:** wyraźny outline (Tailwind ring-2 ring-blue-500)

---

## Następne kroki

1. **Utworzenie Design System w Tailwind** (konfiguracja colors, spacing, typography w tailwind.config.js)
2. **Implementacja Base Layout Blade** (app.blade.php z sekcjami nav, main, footer)
3. **Stworzenie komponentów Blade** wymienionych powyżej
4. **Testy responsywności** na rzeczywistych urządzeniach (Chrome DevTools + BrowserStack)
5. **A/B testing** dla kluczowych decyzji (Tabs vs Cards na desktop dla koszyków)
