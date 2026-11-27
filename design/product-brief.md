# SchoolPulse — product brief (Phase A, design)

Founder: Victor Wambua, Nairobi. Product 8 of 10. Status: design package + clickable prototype. No backend. All data in the prototype is **synthetic** (fictional "Kilele Junior School"; invented names; no photos of children).

## 1. What it is
An education-intelligence and early-support layer that sits beside the systems a school already uses. Teachers capture attendance, marks and intervention notes fast on a phone. Leaders see school, class, subject and cohort views. A "students to review" queue is driven by **transparent, school-set rules**, and every suggestion says "may need support": it never labels, ranks or punishes a child. Guardians get a permissioned, plain-language view (English/Kiswahili). Privacy and safeguarding are first-class screens, not settings.

## 2. Users
| Role | Device | Main jobs |
|---|---|---|
| Teacher | Phone first | Attendance (<30 s), marks grid, log a note, review suggestions, run cases |
| Head / deputy | Desktop, some phone | Dashboards, rule thresholds, reports, case oversight, import |
| Guardian | Phone | See attendance/results in plain words, agreed support plan, set permissions, message teacher, request data copy/deletion |
| School admin / DPO contact | Desktop | Access log, break-glass review, data requests, retention, users/roles |
| Counsellor / DSL | Both | Restricted notes, safeguarding cases |

## 3. Research confirmation (what was read, what could not be)
Method: pages fetched with a fetch tool and web search. "Read" = full page text returned to me. "Search summary" = I only saw a search-engine summary, not the page. Nothing below bypasses a block.

### 3.1 OECD PISA 2025 Kenya country note — NOT confirmed
- Direct fetch of the URL in the brief (`oecd.org/.../kenya_3cba764d-en.html`) returned **HTTP 403** (also for the publication landing page). I did not try to get around it.
- The page's existence and title ("Fifteen-year-old students in Kenya and the context in which they learn") appear in search results. From search summaries only: Kenya took part in PISA for the first time in 2025 and scored below the OECD average; one figure reported is **13% of Kenyan students saying upsetting information about them was posted online without consent at least a few times a month (OECD average 3%)**; the note includes a truancy measure but its Kenya value was not retrieved.
- **Mismatch with the founder brief:** I could not verify the brief's three claims. "Shortages of resources/staff": nothing found. "Bullying": only the online-posting figure above, which is not the same as general bullying. "Attendance concerns": a truancy measure exists; the value was not retrieved. These claims must not be quoted in marketing until someone reads the note directly.
- Action: open the note in a normal browser and record exact figures before any use.

### 3.2 Competency-based curriculum (CBC) assessment — partly confirmed, kept configurable
- KICD page (`kicd.ac.ke/cbc-curriculum/`) returned 404; not read.
- Read in full: The Star explainer on the new KJSEA grading (Dec 2025). It describes **four performance levels (Exceeding, Meeting, Approaching, Below Expectation), each split into two, giving an eight-point scale**, and a final Grade 9 result combining KPSEA (Grade 6) 20%, Grades 7–8 school-based assessment 20% and the Grade 9 national assessment 60%. The same article's published percentage ranges **overlap** (e.g. 21–39% and 31–40%), so exact boundaries are unreliable from that source.
- Search summaries (Standard, Citizen, Kenyans.co.ke) agree on no aggregate/mean score and the 20/20/60 split; one vendor page gives a conflicting KPSEA weighting and was disregarded; sources disagree about the timing of earlier school-based assessments.
- **Design consequence:** SchoolPulse ships **no baked-in national grading table**. Bands (names, cut-offs, descriptions) are configurable per school (Setup → Competency bands). Demo bands ("Band 1–4") are placeholders. Learning areas are generic. A school or the founder must map to the official scheme from KNEC documents before pilot.

### 3.3 NEMIS / UPI — context confirmed, integration NOT available
- Search summaries: learners have had a Unique Personal Identifier (UPI) via NEMIS since about 2018; reports describe duplicate/uncaptured records and outages; in May 2025 the Ministry announced a team to build a successor (KEMIS), with NEMIS expected to run in parallel for a transition. Status after 2025 not confirmed.
- **No public, documented API for third-party access was found.** SchoolPulse therefore does not claim NEMIS/KEMIS integration. Plan: an optional "UPI" reference field and **CSV import**; any live link only after written approval and documentation from the Ministry.

### 3.4 Existing school systems (peer scan; vendor claims unverified)
- **Zeraki Analytics** (Kenya): described as mobile-first, covering exam analytics, attendance, timetabling, parent communication and fees. Adoption claims conflict between sources (e.g. "over half of Kenya's high schools" vs "nearly 50,000 schools"); founding year also conflicts. TechCrunch reports a US$1.8m seed round.
- **ShuleSoft** (Tanzania-based): integrated academic and administrative suite.
- Others seen only in directory pages: iOSoft, OpenEduCat (CBC records, M-Pesa fees).
- **Eduweb:** no results found. ClassDojo/Edmodo-type tools: not researched, no claim made.
- **Positioning:** complements them. SchoolPulse does not do fees, timetabling or full report-card publishing. Its wedge is the **early-support loop** (transparent flags → owned interventions → outcome) and child-privacy tooling. CSV import maps columns from whatever system the school already exports from. Compatibility with specific vendors is not claimed.

### 3.5 Early-warning indicators
- Search summaries of Colorado Dept of Education pages, a National Research Council report and a Frontline Education summary: **attendance, behaviour and course performance ("ABC")** are the indicators most associated with later dropout in research by Balfanz and colleagues; chronic absenteeism is highlighted as an early signal. **Thresholds differ across sources** (e.g. 10% of days missed, 20 days, grade-point below 2.0 for grades 6–8) and the NRC notes no common absolute attendance threshold across districts studied. All evidence cited is US-based.
- **Design consequence:** SchoolPulse uses attendance + course performance + missed assessments rules (behaviour is a phase-2 school-defined input). Thresholds are **editable, labelled as examples, shown on every flag**, and not presented as validated for Kenya. Indicators are prompts for human review, not predictions.

### 3.6 Child-data protection — partially verified; legal review required
- Data Protection Act 2019: the Act's contents list titles **section 33 "Processing of personal data relating to a child"**. Law-firm and news commentary (Clyde & Co, Citizen Digital, Bowmans) describe it as requiring parental/guardian consent and processing that protects the child's rights and best interests. I did not read the statutory wording itself.
- The ODPC publishes a **Guidance Note for the Education Sector** (Feb 2024) and a **Guidance Note for Processing Children's Data** (2025). The PDFs were fetched but their text could not be extracted; **not read**. Commentary says the ODPC has penalised a school for posting minors' images without parental consent.
- **Children Act, school safeguarding policies, mandatory-reporting duties, retention periods: not fetched — confirm with counsel.** Retention figures in the prototype are placeholders.
- No compliance claim is made. Design choices reflect the direction of travel: minimal PII on screens, no photos, guardian permissions, access logging, break-glass for sensitive notes, retention/export/deletion workflows, no automated decisions about children.

## 4. Principles
1. Teacher time is the scarce resource: every capture flow is measured in taps and seconds.
2. Transparent by default: no hidden scores; each flag shows rule, data, threshold.
3. Humans decide: AI/rules prompt; staff act; nothing is sent, labelled or ranked automatically.
4. Minimum necessary data on every screen; names can be hidden.
5. Complement, don't replace: import first.
6. Honest data: synthetic labelled; no invented curriculum, statistics or integrations.

## 5. Commercial hypothesis (from the spec; unvalidated)
School subscriptions; multi-school networks; NGO licensing; institutional analytics; sponsored deployments. No pricing or market-size figures are asserted here.

## 6. Out of scope for Phase A
Backend, real SMS/email, real LLM, live NEMIS/KEMIS link, fees, timetabling, photos, report-card publishing.
