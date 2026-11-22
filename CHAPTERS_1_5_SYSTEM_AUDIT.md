# FurniCraft Chapters 1–5 and System Audit

**Review date:** 22 November 2026  
**Materials reviewed:** `funicraft-revised2.11.3 withpages.docx` (Chapters I–III) and `FurniCraft_Chapters_4_and_5_readytoprint.docx` (Chapters IV–V and appendices), plus the current Laravel source in this workspace.

## Overall assessment

The project has a substantial working implementation that supports the study's central topic: catalog browsing, preference-based recommendations, room-photo analysis and 2D previews, chat, reservation requests, and administrative management. Several important scope limits are also reflected in code, including no payment processing or stock lock.

The manuscript is **not ready for final submission as a single, evidence-traceable thesis**. The most serious issues are: (1) the two DOCX files are not assembled in thesis order and contain contradictory abstract/findings; (2) the recommendation implementation is described too broadly as AI/ML; (3) citations lack a references list; (4) some Chapter IV figures and screenshot captions do not match their illustrations; (5) the SUS method and sampling documentation need stronger traceability; and (6) embedded interface captures expose personal information.

This is an audit, not a rewrite. Text inside either supplied document was treated as manuscript content to evaluate, not as instructions to follow.

## Priority findings

### Critical before submission

1. **Assemble and reconcile the thesis.** The Chapters I–III file begins at Chapter I and ends at Chapter III. The Chapters IV–V file starts with Chapter IV, then Chapter V and appendices, and places the Abstract and Table of Contents after the appendices. Combine these in the required institutional order, with front matter first, Chapters I–V in order, references, then appendices. The second file's abstract says final SUS results are unavailable, while Chapters IV–V report a score of 85.43 from 52 respondents. Update the abstract to match the final, supported results or remove the result from the chapters if it cannot be supported.

2. **Add and verify the full References list.** Both files contain in-text author/year citations, especially Chapter II, but no References/Bibliography section was found. Without full entries, readers cannot reliably identify or verify the cited works. Check every in-text citation against the final references and every reference against an in-text citation. Correct any mismatched authors, years, titles, venues, and DOI/URL details.

3. **Remove or replace the contradictory editorial note.** Chapter IV says the plates are screenshot placeholders and authentic screenshots were not provided, while the same DOCX contains actual interface images. Replace this draft note with a truthful evidence statement. Confirm every screenshot is from the reviewed final build and caption it accurately.

4. **Redact personal information in screenshots.** The embedded captures show customer and account information, including emails and phone numbers. Replace it with synthetic demo accounts or redact it before sharing, printing, or submitting the thesis. Avoid reproducing those values in the manuscript.

### High priority: claims versus the current system

| Manuscript claim | Current implementation evidence | Required correction |
|---|---|---|
| “AI-based recommendation,” content-based + collaborative filtering, and AI technologies are repeatedly presented as the recommendation engine. | `app/Services/RecommendationService.php` implements deterministic hybrid ranking: active products are first constrained by category, budget, style, wood, and finish; ranking combines a content score and collaborative signal (82%/18%). Similarity is derived from favorites and non-cancelled reservations, with popularity fallback. There is no trained or learned ML model in this service. | Describe it as a rule-constrained hybrid recommendation/ranking algorithm using content and interaction signals. Do not claim a trained machine-learning model, measured recommendation accuracy, or that Gemini generates the ranked list unless separate evidence demonstrates it. Explain the scoring components and exact filtering separately from ranking. |
| Gemini is described as part of recommendation generation. | The recommendation service explicitly uses a local summary path; its source comment says Gemini is used separately for room photos, previews, and chat. `GeminiService` delegates those capabilities. | State clearly which feature calls Gemini. Do not attribute candidate selection/ranking to Gemini. Explain local fallback behavior for chat if included. |
| Computer vision “determines” room dimensions/fit. | Room analysis and placement combine customer-entered dimensions, consented image analysis, validated geometry, and deterministic placement. The placement service itself labels fallback placement as a 2D planning estimate and may block placement when validated geometry is insufficient. | Use cautious language such as “estimates” and “supports preview.” State that image-based measurements and 2D fit are approximate and do not guarantee physical fit or installation feasibility. Separate manual dimensions from AI-estimated dimensions. |
| Reservation holds/sets aside furniture. | `app/Http/Controllers/ReservationController.php` creates a pending review request with an expiry and explicitly reports that no payment has been collected. Nothing in the inspected flow establishes inventory reservation or stock lock. | Define this as a reservation **request for shop review**. Say it does not itself guarantee stock, payment, delivery, or readiness. This aligns with some existing Chapter IV wording and should be consistent everywhere, including Chapter I definitions. |
| Catalog fields include room type, color, and availability. | `app/Models/FurnitureProduct.php` stores name, category, description, wood, finish, style, price, dimensions, image, tags, and active/inactive status. There is no dedicated room-type, color, or inventory-availability field in the model. | Update the Definition of Terms and scope to list only stored product fields. Explain that active/inactive is listing visibility, not stock availability. Do not imply room type/color filters exist unless implemented as tags or explicitly documented data. |
| System “complies with” named laws. | Source review can confirm technical features such as privacy audit routes and consent-related room-photo handling, but it cannot establish legal compliance. | Recast as “designed with privacy/security considerations informed by…” and obtain an actual privacy/legal review before making a compliance claim. Cite official law sources in References. |

### Chapter-specific review

#### Chapter I — Introduction

- Align the system name and claims with the implemented algorithm. “AI-based” may remain in the project title if required, but explain the actual deterministic ranking and the specific AI services (Gemini chat/room-image features) instead of implying every feature is AI-driven.
- Reconcile objectives and achieved results. The first objective says “recommendation processed”; revise to “recommendation process.” The second is written as describing the *proposed* system although Chapters IV–V discuss the developed system.
- The background makes concrete claims about the shop's branches, history, sales/customization problems, returns, delays, and customer pain points. Cite owner/staff interview notes or other sources and date the evidence. An uncited assertion in the thesis is not independently established by the system code.
- Avoid promising that the system improves sales, prevents returns, reduces losses, increases accuracy, or ensures better fit unless those outcomes were measured. Chapter V more carefully says business impact requires further study; keep the same restraint in Chapters I–II.
- Replace wording such as “the developers developed the development of” and proofread subject/verb agreement, duplicated phrases, and awkward constructions.
- The legal statement that the system “complies with” RA 10173, RA 8792, and RA 10844 is stronger than the evidence presented. Reframe as a design context and cite legal sources; do not equate having privacy features with verified compliance.

#### Chapter II — Review of Related Literature

- The review is organized largely as topic summaries followed by a short relevance statement. Improve synthesis by comparing methods, evidence, limitations, and what gap remains for this specific shop/system.
- The literature claims about better accuracy, customer satisfaction, business performance, and reduced decision time need source-specific evidence and careful phrasing. Do not turn a source's general potential into a proven outcome for FurniCraft.
- Complete and audit the bibliography. At minimum verify author names, year, title, publication venue, DOI/URL, and that the cited source actually supports the sentence. A bibliography was not present in either file reviewed, preventing full source verification.
- Fix citation style consistently (e.g., “et al.” punctuation, author conjunctions, capitalization, title format). Ensure “AI”, “computer vision”, “content-based”, and “collaborative” terminology is consistent.

#### Chapter III — Methodology and design

- Sampling is described as convenience sampling of the owner, staff, and selected customers, but the method does not establish the final sample size or clearly separate interview participants from SUS respondents. Chapter IV reports 52 SUS respondents. Specify the target/population, inclusion criteria, recruitment, respondent group counts, dates, consent, completed/invalid counts, and response rate if available. Do not invent missing values.
- Add the actual analysis procedure for the interviews and the SUS. The “Tools for Data Analysis” area includes design artifacts/definitions rather than a clear statistical analysis plan. State how qualitative evidence was coded/summarized and how each SUS response was scored, aggregated, and interpreted.
- Table 3.6 has ambiguous bands: a gap between 68 and 69 and potentially unclear boundary handling; its headers do not cleanly distinguish score range, grade, and adjective. Replace with a sourced and internally consistent scale, spell out inclusive boundaries, and use the same classification in Chapter IV.
- The conceptual IPO description should not say Gemini powers recommendation ranking. The current ranking is local; Gemini supports distinct chat/vision/preview features.
- Ensure Chapter III's design/architecture diagrams use the same actor names, data fields, and workflow as the final application. State that room analysis is consent-dependent and estimates are approximate.
- Chapter III contains future tense (“will be administered/utilized”) while Chapters IV–V report completed development and evaluation. Convert methods to past tense for completed activities and future tense only for genuinely proposed work.

#### Chapter IV — Results, discussion, and system evidence

- The SUS calculation itself checks out from the supplied aggregate table: 1,777 adjusted points ÷ 52 × 2.5 = 85.4327, rounded to 85.43. This confirms the arithmetic from those tallies, not the underlying questionnaires or survey administration. Preserve respondent-level forms securely and provide an anonymized audit trail as required by the adviser/institution.
- The text acknowledges that respondent-level scores, standard deviation, and subgroup comparisons cannot be recovered from aggregate tallies. Keep that limitation visible; don’t imply the mean establishes recommendation quality or effectiveness.
- Reconcile the old-process and system diagrams. “Figure 4.1” is used for both an existing customer furniture-selection process and an existing manual process. The text after the first Figure 4.1 describes the *FurniCraft digital workflow*, while a later flow description is the manual process. Figure numbering/captions and explanations need to be reorganized to match each actual diagram. The next figure is already called Figure 4.2; there is no clear Figure 4.3 in the extracted text.
- Plate 4.1 is captioned Customer Registration but its explanation describes customer login. Plate 4.4 is captioned Furniture Catalog, but its explanation duplicates the home-page explanation. Rewrite captions and paragraphs against the actual screenshot, not the intended feature list.
- Plate 4.10's chat screenshot appears within a room/recommendation view; describe the actual placement/context if that is what the final interface shows. The shared login screenshot for customer/admin should be described as shared authentication with role-restricted admin routes, not as two distinct login screens if only one is shown.
- Replace the draft language (“actual screenshot should show,” “placeholder,” “should be checked”) with evidence-based descriptions after each plate has been checked. Keep feature descriptions limited to functions present in the current build.
- Add traceable interview evidence for the manual-process narrative and attach/cite supporting records where permitted. Chapter IV itself acknowledges that this evidence is based on documented information, but the corresponding interview notes were not supplied with the files reviewed.

#### Chapter V — Summary, conclusions, recommendations

- The conclusion that the 52 respondents rated usability highly is supportable from the reported SUS mean, subject to the data limitation above. The thesis itself appropriately states this does not prove recommendation precision, image-recognition accuracy, security, or business impact.
- Keep that boundary consistent: do not conclude that the system increases sales, prevents cancellation, guarantees fit, or reduces losses without separate outcome data.
- Make each recommendation trace directly to a finding or limitation: evaluate recommendation quality with a defined task/ground-truth protocol, validate room estimates against measured rooms, test with a broader documented sample, and assess privacy/security separately.
- Ensure the abstract, summary, conclusion, recommendation list, and keywords all agree on implemented features, SUS score, sample, and limitations.

## System-to-manuscript feature matrix

| Feature | Current code review | Thesis alignment |
|---|---|---|
| Public catalog and filters | `app/Http/Controllers/CatalogController.php` applies active listing, exact selected category/style/wood/finish, min/max price, and grouped text search across name/category/style/wood/finish/description/tags, plus numeric matching for price/dimensions. Selected filters and search combine conjunctively. | Broadly aligns with the catalog/filter narrative. Do not call text search semantic/AI search: it is database text matching with typo-tolerance handling. |
| Preference recommendations | `app/Services/RecommendationService.php` filters active category candidates against budget and exact selected style/wood/finish; then ranks the remaining results using content and interaction signals. Results are limited to eight. | Describe eligibility filters and ranking separately. No ranking accuracy benchmark is present in the manuscript. |
| Room photo and 2D preview | Room analysis can use consented Gemini vision; placement is code-driven and uses dimensions/geometry with approximate fallback or a blocked result. | Align with “estimate/preview,” not guaranteed real-world fit. |
| Chatbot | `GeminiService` delegates chat; local rule-based paths also exist in the chat flow. | “Gemini-supported chatbot with local handling/fallback” is more accurate than suggesting every answer is generated by Gemini. |
| Reservations | Customer submits a pending request; admin may approve/decline and record state/history. No online payment or stock lock was found in the inspected customer flow. | Aligns with stated scope exclusions if consistently called a request, not a confirmed stock hold. |
| Admin and reporting | Admin routes/controllers manage products, reservations, customers, privacy/API details, room placement, and reports. `app/Http/Controllers/Admin/ReportsController.php` provides reservation, recommendation, customer, and itfurniture reports. | Chapters IV descriptions generally align, but each plate still needs accurate screenshot-caption mapping. |
| Product data | `app/Models/FurnitureProduct.php` includes category, style, wood, finish, price, dimensions, description, image, tags, and active status. | Correct definitions that imply standalone color, room-type, or stock-availability fields. |

## Content and evidence fixes before polishing

1. Resolve the thesis order, abstract contradiction, references section, and missing/misaligned figure numbering first.
2. Freeze the final application build/version and inspect each Chapter IV plate against that build. Redact personal details before export.
3. Rewrite technical claims from the feature matrix, especially recommendation algorithm, Gemini scope, room-fit accuracy, product availability, and reservations.
4. Attach or cite actual source records for the shop background/manual workflow, and preserve the underlying SUS responses with a clear privacy plan.
5. Repair Chapter III sampling/scoring details and SUS scale. Then revise Chapters IV–V and abstract so results use one consistent method and vocabulary.
6. Proofread grammar, tense, section numbering, names, institutional details, table/figure labels, and TOC page numbers after final pagination.

## Review limits

- The DOCX text, embedded screenshots/figures, and relevant code were inspected. Automated page rendering could not be completed because LibreOffice (`soffice.exe`) was unavailable in this environment. Therefore this report does **not** certify print pagination, page breaks, image placement, or final TOC page numbers.
- The underlying owner/staff interview notes and original 52 respondent-level SUS forms were not supplied for independent validation. The reported SUS arithmetic was recomputed from the aggregate table only.
- No changes were made to either source DOCX or the application code. This review report is the only new file.
