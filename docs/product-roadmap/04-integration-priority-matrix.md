# Integration feasibility and weighted priority matrix

Status: Proposed, 2026-11-29. This matrix and the [37 candidate profiles](03-plugin-integration-research.md) form one joined assessment keyed by candidate ID. Profiles hold category, official website/docs/directory, current compatibility, model/APIs, user-facing capabilities, risks, edition distribution and outstanding questions. These tables add reproducible ratings, feasibility, effort, maintenance/testing burden, commercial hypothesis, confidence and milestone routing. Keeping related columns in joined tables is intentional; no candidate is supported merely by appearing here.

## Methodology

Rate nine dimensions 1–5, with higher always better: **D** demand/adoption (15%), **V** customer value (15%), **S** strategic alignment (15%), **C** commercial opportunity (10%), **F** feasibility (10%), **R** architectural reuse (10%), **E** effort efficiency (10%), **M** maintenance economy (8%), **K** safety/compatibility confidence (7%). Score = sum(weight × rating) / 5, range 20–100. E/M/K are inverse-cost ratings: 5 means low effort/burden/risk, 1 means high. All ratings are analyst judgments, not measured customer or revenue statistics.

Demand anchors: 5 = very large retrieved adoption plus direct fit; 4 = substantial retrieved adoption and plausible relevance; 3 = smaller retrieved adoption or observed direct use; 2 = unknown/weak adoption or GridMaster-specific demand evidence; 1 = little relevant evidence. Unknown adoption is conservatively scored 2, not fabricated as zero. Commercial value reflects likely willingness to fund specialized behavior, but has no customer validation. Other ratings follow documented storage/API availability, source coupling and domain safety.

One rating point changes the total by 1.4–3 points; differences under five points are practical ties. Unknown demand/commercial inputs can move rankings by roughly ten points across plausible scenarios. Re-score after at least five interviews per chosen segment, an exact-version spike and real-data profiling. Do not optimize decimal rankings over readiness gates.

Scores prioritize opportunities within prerequisites. P0 correctness/scale work and access obligations override numerical rankings. P1 is the proposed first investment wave, P2 a later vertical, Conditional requires a funding/evidence gate, Deferred is no delivery commitment. Confidence is independent of score. All native adapters depend on GM-M01 plus relevant GM-M02/03 contracts; detailed prerequisites are in milestone docs. Safety compatibility must move earlier if an affected supported configuration is found to leak data.

## Scores

| ID / plugin | D | V | S | C | F | R | E | M | K | Score /100 |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| FLD-02 ACF | 5 | 5 | 5 | 5 | 4 | 5 | 3 | 4 | 3 | 89.6 |
| COM-01 WooCommerce | 5 | 5 | 5 | 5 | 4 | 5 | 3 | 3 | 3 | 88.0 |
| COM-02 EDD | 3 | 4 | 5 | 4 | 5 | 5 | 4 | 4 | 4 | 84.0 |
| FLD-01 Native WordPress | 3 | 5 | 5 | 3 | 5 | 5 | 4 | 4 | 3 | 83.6 |
| LIST-03 WP Job Manager | 3 | 4 | 5 | 4 | 5 | 5 | 4 | 4 | 3 | 82.6 |
| LMS-02 Tutor LMS | 4 | 5 | 5 | 4 | 4 | 5 | 3 | 3 | 2 | 81.6 |
| LOC-02 Polylang | 2 | 5 | 5 | 4 | 4 | 5 | 4 | 3 | 3 | 79.0 |
| LMS-01 LearnDash | 2 | 5 | 5 | 5 | 4 | 5 | 3 | 3 | 2 | 77.6 |
| LOC-01 WPML | 2 | 5 | 5 | 4 | 4 | 5 | 3 | 3 | 3 | 77.0 |
| EVT-01 The Events Calendar | 4 | 5 | 5 | 4 | 3 | 4 | 2 | 2 | 3 | 75.4 |
| ACC-02 PMPro | 2 | 5 | 5 | 4 | 4 | 5 | 3 | 3 | 1 | 74.2 |
| FLD-03 Meta Box | 2 | 4 | 5 | 4 | 4 | 5 | 3 | 3 | 3 | 74.0 |
| LIST-04 Simple Job Board | 2 | 4 | 4 | 3 | 4 | 5 | 4 | 4 | 3 | 72.6 |
| ACC-01 MemberPress | 2 | 5 | 5 | 4 | 3 | 5 | 3 | 3 | 1 | 72.2 |
| FLD-04 Pods | 2 | 4 | 5 | 4 | 3 | 5 | 3 | 3 | 3 | 72.0 |
| LIST-02 Easy Property Listings | 2 | 4 | 4 | 4 | 4 | 5 | 3 | 3 | 3 | 71.0 |
| LOC-03 TranslatePress | 2 | 5 | 4 | 3 | 3 | 4 | 4 | 3 | 3 | 70.0 |
| LMS-03 LifterLMS | 2 | 4 | 4 | 4 | 4 | 5 | 3 | 3 | 2 | 69.6 |
| SRCH-01 Relevanssi | 2 | 4 | 4 | 3 | 4 | 4 | 4 | 3 | 3 | 69.0 |
| LMS-06 Sensei | 2 | 4 | 4 | 3 | 4 | 5 | 3 | 3 | 2 | 67.6 |
| ACC-03 Restrict Content Pro | 2 | 5 | 4 | 3 | 3 | 5 | 3 | 3 | 1 | 67.2 |
| EVT-03 WP Event Manager | 2 | 4 | 4 | 3 | 4 | 4 | 3 | 3 | 3 | 67.0 |
| DIR-01 Directorist | 2 | 4 | 4 | 4 | 3 | 4 | 3 | 3 | 3 | 67.0 |
| DIR-03 HivePress | 2 | 4 | 4 | 3 | 4 | 4 | 3 | 3 | 3 | 67.0 |
| FLD-06 Toolset | 2 | 4 | 4 | 4 | 3 | 4 | 3 | 3 | 3 | 67.0 |
| SRCH-02 SearchWP | 2 | 4 | 4 | 4 | 3 | 3 | 3 | 3 | 3 | 65.0 |
| DIR-02 GeoDirectory | 2 | 5 | 4 | 4 | 3 | 3 | 2 | 2 | 3 | 64.4 |
| COM-03 FluentCart | 2 | 4 | 4 | 4 | 3 | 4 | 2 | 2 | 3 | 63.4 |
| LMS-04 LearnPress | 2 | 4 | 4 | 3 | 3 | 4 | 3 | 2 | 2 | 62.0 |
| DIR-04 Business Directory Plugin | 2 | 4 | 3 | 3 | 3 | 4 | 3 | 3 | 3 | 62.0 |
| FLD-05 JetEngine | 2 | 4 | 4 | 4 | 2 | 3 | 2 | 2 | 3 | 59.4 |
| COM-04 SureCart | 3 | 4 | 4 | 4 | 2 | 3 | 1 | 2 | 2 | 59.0 |
| LIST-01 Estatik | 2 | 4 | 4 | 4 | 2 | 3 | 2 | 2 | 2 | 58.0 |
| EVT-02 MEC | 2 | 4 | 4 | 3 | 2 | 3 | 2 | 2 | 3 | 57.4 |
| EVT-04 Events Manager | 2 | 4 | 3 | 3 | 3 | 3 | 2 | 2 | 3 | 56.4 |
| LMS-05 MasterStudy | 2 | 4 | 3 | 3 | 2 | 3 | 2 | 2 | 2 | 53.0 |
| COM-05 Ecwid | 2 | 3 | 2 | 3 | 2 | 2 | 1 | 2 | 2 | 43.0 |

## Delivery, burden and confidence

Effort is experienced-engineer working days including focused implementation, docs and QA, excluding prerequisite infrastructure, unavailable paid fixtures and review delays. Shared work is not additive across adapters. Low–medium complexity means a bounded post-backed adapter; High means custom storage/API/recurrence or access semantics. Medium burden requires version-pair/edge fixtures; High adds paid extensions, occurrence/access/API matrices. Specific security/access risks and unresolved APIs are in every linked profile, not averaged away by a score.

| ID / plugin | Class | Feasibility / complexity | Effort days | Test / maintenance burden | Commercial hypothesis | Priority / milestone | Confidence |
| --- | --- | --- | --- | --- | --- | --- | --- |
| COM-01 WooCommerce | A+B+C | Good / Medium | 7–12 | Medium | Very high | P1 / GM-M05 | High |
| COM-02 EDD | A+C | Good / Low–medium | 5–8 | Medium | High | P1 / GM-M08 | High |
| COM-03 FluentCart | A+C+D | Conditional / High | 7–12 | High | High | Conditional / GM-M13.1 | Medium |
| COM-04 SureCart | A+C+D | Conditional / High | 3–5 spike; 10–18 build | High | High | Conditional / GM-M13.2 | Medium |
| COM-05 Ecwid | D | Conditional / High | 12–20 | High | Moderate | Deferred / after GM-M13 | Medium |
| LMS-01 LearnDash | A+B+C | Good / Medium | 6–10 | High | Very high | P2 / GM-M10.1 | High public / medium private |
| LMS-02 Tutor LMS | A+B+C | Good / Medium | 6–10 | High | High | P2 / GM-M10 | Medium |
| LMS-03 LifterLMS | A+B+C | Good / Medium | 6–10 | High | High | Deferred / after GM-M10 review | Medium |
| LMS-04 LearnPress | A+B+C | Conditional / Medium | 6–10 | High | Moderate | Deferred / after GM-M10 review | Medium |
| LMS-05 MasterStudy | A+B+C; D conditional | Conditional / High | 8–14 | High | Moderate | Deferred / evidence required | Low |
| LMS-06 Sensei | A+B+C | Good / Medium | 5–9 | High | Moderate | Deferred / after GM-M10 review | Medium |
| EVT-01 The Events Calendar | A+B+C+D | Conditional / High | 8–14 | High | High | P2 / GM-M11 | High |
| EVT-02 MEC | A+C+D conditional | Conditional / High | 8–14 | High | Moderate | Deferred / after GM-M11 | Low |
| EVT-03 WP Event Manager | A+B+C | Good / High | 5–9 | High | Moderate | Deferred / after GM-M11 | Medium |
| EVT-04 Events Manager | A+B+C+D | Conditional / High | 8–14 | High | Moderate | Deferred / after GM-M11 | Medium |
| DIR-01 Directorist | A+B+C | Conditional / Medium | 6–10 | Medium | High | Deferred / after GM-M14 | Medium |
| DIR-02 GeoDirectory | A+C+D | Conditional / High | 8–14 | High | High | Deferred / GM-M13 + GM-M14 | Medium |
| DIR-03 HivePress | A+B+C | Good / Medium | 5–9 | Medium | Moderate | Deferred / after GM-M14 | Medium |
| DIR-04 Business Directory Plugin | A+B+C; D conditional for field storage | Conditional / High | 5–9 | High | Moderate | Deferred / after GM-M14 | Medium |
| LIST-01 Estatik | A+B+C; D unresolved | Conditional / High | 7–12 | High | High | Deferred / after GM-M14 | Low |
| LIST-02 Easy Property Listings | A+B+C | Good / Medium | 5–8 | Medium | High | Conditional / GM-M14 | Medium |
| LIST-03 WP Job Manager | A+B+C | Good / Low–medium | 4–7 | Medium | High | P1 / GM-M09 | High |
| LIST-04 Simple Job Board | A+B+C | Good / Medium | 4–7 | Medium | Moderate | Deferred / after GM-M09 | Low |
| ACC-01 MemberPress | B+C | Conditional / High | 5–9 | High | High | Safety conditional / GM-M12.1 | Medium |
| ACC-02 PMPro | B+C | Good / High | 5–9 | High | High | Safety conditional / GM-M12 | High |
| ACC-03 Restrict Content Pro | B+C | Conditional / High | 4–8 | High | Moderate | Safety conditional / GM-M12.2 | Medium |
| FLD-01 Native WordPress | A+B | Good / Low–medium | 3–5 shared | Medium | Moderate | P1 / GM-M04 | High local |
| FLD-02 ACF | A+B+C | Good / Medium | 6–10 with shared fields | Medium | Very high | P1 / GM-M04 | High |
| FLD-03 Meta Box | A+C+D | Good / High | 5–8 | High | High | Conditional / GM-M04.1 | High model |
| FLD-04 Pods | A+C+D | Conditional / High | 5–8 post mode | High | High | Conditional / GM-M04.2 | High model |
| FLD-05 JetEngine | A+C+D | Conditional / High | 8–14 | High | High | Deferred / after GM-M13 | Medium |
| FLD-06 Toolset | A+B+C | Conditional / Medium | 5–9 | Medium | High | Deferred / after GM-M04.1 | Medium |
| LOC-01 WPML | B+C | Good / Medium | 3–6 within locale slice | Medium | High | P1 / GM-M07 | High docs |
| LOC-02 Polylang | B+C | Good / Medium | 3–5 within locale slice | Medium | High | P1 / GM-M07 | High docs |
| LOC-03 TranslatePress | B+C | Conditional / Medium | 3–5 within locale slice | Medium | Moderate | P1 / GM-M07 | Medium |
| SRCH-01 Relevanssi | B+C | Good / Medium | 4–7 | Medium | Moderate | Deferred / evidence after GM-M02 | High docs |
| SRCH-02 SearchWP | B+C+D conditional | Conditional / High | 5–9 | High | High | Deferred / evidence after GM-M02 | Medium |

## Interpretation and dependencies

Typed ACF/native-field support is the strongest missing broad capability. EDD and WP Job Manager are comparatively small meaningful vertical adapters. WooCommerce has major existing value and is an improvement investment, not missing integration. Tutor/LearnDash public catalogues have credible premium value; progress dashboards increase access risk and are excluded initially. TEC has strong documented reach but recurrence and timezone semantics justify a later independent slice.

FluentCart may remain mostly a WP source with custom hydration; verify that before adopting a result framework. SureCart/Ecwid, GeoDirectory, Pods ACT and JetEngine CCT justify a future optional source boundary only after customer validation. Membership and multilingual plugins are compatibility contexts, not additional grid types.

The first five implementation priorities are GM-M01, GM-M02, GM-M03, GM-M04 and GM-M05. GM-M06 compatibility work runs continuously with those slices, not after all integrations. Free retains useful CPT/field/embed features; Pro funds native domain semantics. The [roadmap](12-development-roadmap.md) is the authoritative execution sequence, including conditional/deferred gates.
