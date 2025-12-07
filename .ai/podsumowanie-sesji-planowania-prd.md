1. System jest zaprojektowany na sztywny format 5 liczb.
Model "Oracle Brain" w Rust generuje Output: 80 floatów, co odpowiada pełnej puli liczb Multi Multi (1-80). System pobiera 5 najwyżej ocenionych indeksów (top-k) z tego wektora.
Użytkownik nie wybiera ilości liczb. System zawsze gra strategią "5 skreśleń", co drastycznie upraszcza interfejs i pozwala na stałą cenę zakładu w wyliczeniach budżetowych.
2. Multi Multi (losowania 14:00 i 22:00). Przycisk "Generuj" tworzy kupon na najbliższe główne losowanie. To eliminuje potrzebę ciągłej aktualizacji bazy co kilka minut.
3. Tak, " (codziennie po 22:15), aby pobierać wyniki z danego dnia i przeliczać trafienia w nocy. Pliki mbnet są plikami tekstowymi, łatwymi do parsowania liniowego
4. architekturę sieci neuronowej, odrzucając drzewa decyzyjne (XGBoost).

Typ: MLP (Multi-Layer Perceptron).

Biblioteka: Candle (Rust).

Input: Wektor ~90 cech (One-hot encoding losowań, daty, sloty czasowe).

Dlaczego nie XGBoost? Plan podkreśla "Rust zamiast Python" w celu eliminacji kosztów chmury i uzyskania "błyskawicznej inferencji" (<50ms). MLP w Candle skompilowane do binarki jest lżejsze niż konteneryzowanie całego stacku Python/Scikit-learn.
5. Gemini 1.5 w Vertex AI ma służyć do "Interpretacji snów", "Strategii koszyków" i "Narracji".

Optymalizacja kosztów: Plan zakłada JSON output. Aby zmieścić się w limitach, Gemini nie generuje liczb, a jedynie wybiera je z "koszyka" dostarczonego przez Rust lub dopisuje do nich historię.

Prompt: Powinien wyglądać tak: "Otrzymujesz listę top 20 liczb z modelu ML oraz opis snu użytkownika. Wybierz 5 liczb z listy, które symbolicznie pasują do snu, i uzasadnij wybór w jednym zdaniu."

6. "Czysta numerologia - data urodzenia, znak zodiaku".

Podejście: Aby spełnić wymóg determinizmu (spójne wyniki), algorytm w PHP powinien wyliczać "Liczbę Drogi Życia" (suma cyfr daty urodzenia) oraz przypisywać stałe "Szczęśliwe liczby" do znaku zodiaku (np. Baran = 7, 12...).

Koszyk ASTRO: Stanowi 50% budżetu, więc jest to strategia kluczowa. Nie używa ML, tylko sztywnej matematyki daty.
7. System przechowuje pełne dane potrzebne do weryfikacji każdego poziomu wygranej.

Dane: Tabela coupons (zapisane JSON[5]) vs tabela draws (wyniki).

Raportowanie: Skuteczność jest mierzona automatycznie. "Frontend pokazuje 'pewność' predykcji", a po losowaniu system powinien oznaczyć kupon jako wygrany/przegrany.

Logika: W Multi Multi (przy grze na 5 liczb) płatne są trafienia 3/5, 4/5 i 5/5. System powinien flagować każde z nich.
8. Architektura sugeruje następujący przepływ (zgodny z diagramem w sekcji Finalna Architektura):

Login: Google OAuth (wymagane do zapisania profilu).

Input: Ekran z polami: Opis snu / przeczucie + Budżet (PLN).

Processing (Loader): Backend pyta Rusta o liczby -> Backend pyta Gemini o interpretację -> Backend składa koszyki.

Wynik: Dashboard wyświetlający 3 sekcje (Core, Shadow, Astro) z konkretnymi kuponami i wyjaśnieniem "dlaczego te liczby".

9. Architektura: Docker. Serwis Rust jest lekki ("< 50MB").

Hosting: Plan sugeruje jeden serwer. "Rust service" działa obok "Laravel Backend". Nie ma potrzeby rozdzielania tego na osobne maszyny przy tej skali.

Baza: MySQL/MariaDB na tym samym hoście.
10. Przechowywane dane: email, google_id, birth_date, dream_text (który może być bardzo prywatny!).

Polityka: Ze względu na przechowywanie treści snów i dat urodzenia, mechanizm "Delete Account" w profilu użytkownika jest technicznie niezbędny, aby wyczyścić tabele users i prediction_sessions.
---

Jesteś asystentem AI, którego zadaniem jest podsumowanie rozmowy na temat planowania PRD (Product Requirements Document) dla MVP i przygotowanie zwięzłego podsumowania dla następnego etapu rozwoju. W historii konwersacji znajdziesz następujące informacje:
1. Opis projektu
2. Zidentyfikowany problem użytkownika
3. Historia rozmów zawierająca pytania i odpowiedzi
4. Zalecenia dotyczące zawartości PRD

Twoim zadaniem jest:
1. Podsumować historię konwersacji, koncentrując się na wszystkich decyzjach związanych z planowaniem PRD.
2. Dopasowanie zaleceń modelu do odpowiedzi udzielonych w historii konwersacji. Zidentyfikuj, które zalecenia są istotne w oparciu o dyskusję.
3. Przygotuj szczegółowe podsumowanie rozmowy, które obejmuje:
   a. Główne wymagania funkcjonalne produktu
   b. Kluczowe historie użytkownika i ścieżki korzystania
   c. Ważne kryteria sukcesu i sposoby ich mierzenia
   d. Wszelkie nierozwiązane kwestie lub obszary wymagające dalszego wyjaśnienia
4. Sformatuj wyniki w następujący sposób:

<conversation_summary>
<decisions>
[Wymień decyzje podjęte przez użytkownika, ponumerowane].
</decisions>

<matched_recommendations>
[Lista najistotniejszych zaleceń dopasowanych do rozmowy, ponumerowanych]
</matched_recommendations>

<prd_planning_summary>
[Podaj szczegółowe podsumowanie rozmowy, w tym elementy wymienione w kroku 3].
</prd_planning_summary>

<unresolved_issues>
[Wymień wszelkie nierozwiązane kwestie lub obszary wymagające dalszych wyjaśnień, jeśli takie istnieją]
</unresolved_issues>
</conversation_summary>

Końcowy wynik powinien zawierać tylko treść w formacie markdown. Upewnij się, że Twoje podsumowanie jest jasne, zwięzłe i zapewnia cenne informacje dla następnego etapu tworzenia PRD.