# Historical monolith symbol coverage

Pinned source: le-mie-finanze @ e74ea0b34fc29bbdd104f487553561bd1290413c, le_mie_finanze/app/index.html, blob 3ae108a72d2bf4b0cd4589c89771e352304803b0.

Regex declaration occurrences: 315. Earlier inventory reported 314; cycle 47 verified 315 regex occurrences and 314 distinct names (parse appears twice). The earlier counting procedure is unknown; syntax-aware verification remains residual. Duplicate names are distinguished by line. IDs here are source locators, not new business rules. Domain is a preliminary location-based grouping, not a semantic certification. Existing rule references indicate historical extracted evidence; remaining symbols require body review, including event handlers and non-function expressions. No raw literals, personal records or source bodies copied.

{"PARTIALLY_REVIEWED":275,"EXCLUDED_WITH_REASON":40,"UNREVIEWED":0}

| Locator | Symbol | Line | Candidate domain | State | Existing rule |
|---|---|---:|---|---|---|
| LMF-SRC-001 | parseIt | 985 | foundation | PARTIALLY_REVIEWED | LMF-02 |
| LMF-SRC-002 | mkNF | 997 | foundation | EXCLUDED_WITH_REASON | Locale display formatter |
| LMF-SRC-003 | money | 1010 | foundation | EXCLUDED_WITH_REASON | Currency display formatter; adjacent date helpers remain separate |
| LMF-SRC-004 | ageStr | 1026 | foundation | EXCLUDED_WITH_REASON | Age label presentation; no personal date ported |
| LMF-SRC-005 | cleanObs | 1126 | foundation | PARTIALLY_REVIEWED | LMF-06 |
| LMF-SRC-006 | themeMode | 1163 | foundation | EXCLUDED_WITH_REASON | Client theme preference |
| LMF-SRC-007 | applyTheme | 1164 | foundation | EXCLUDED_WITH_REASON | DOM theme and animation |
| LMF-SRC-008 | setTheme | 1173 | foundation | EXCLUDED_WITH_REASON | Client theme preference only |
| LMF-SRC-009 | catFromName | 1175 | foundation | PARTIALLY_REVIEWED | BR-09 |
| LMF-SRC-010 | cleanAsset | 1176 | foundation | PARTIALLY_REVIEWED | BR-09/LMF-06 |
| LMF-SRC-011 | migrate | 1186 | foundation | PARTIALLY_REVIEWED | BR-02/LMF-06/LMF-17 |
| LMF-SRC-012 | defLink | 1235 | foundation | PARTIALLY_REVIEWED | LMF-06 |
| LMF-SRC-013 | toV10 | 1243 | foundation | PARTIALLY_REVIEWED | LMF-06/LMF-12 |
| LMF-SRC-014 | loadInitial | 1284 | foundation | PARTIALLY_REVIEWED | BR-20/LMF-06 |
| LMF-SRC-015 | saveMkt | 1303 | foundation | PARTIALLY_REVIEWED | LMF-14 |
| LMF-SRC-016 | snap | 1305 | foundation | PARTIALLY_REVIEWED | BR-11/LMF-16 |
| LMF-SRC-017 | persist | 1312 | foundation | PARTIALLY_REVIEWED | BR-20/LMF-06 |
| LMF-SRC-018 | exportState | 1318 | foundation | PARTIALLY_REVIEWED | LMF-18/PL-01 |
| LMF-SRC-019 | totals | 1323 | foundation | PARTIALLY_REVIEWED | LMF-16 |
| LMF-SRC-020 | prevSnap | 1334 | foundation | PARTIALLY_REVIEWED | BR-11 |
| LMF-SRC-021 | pacStats | 1335 | foundation | PARTIALLY_REVIEWED | LMF-15 |
| LMF-SRC-022 | nextPac | 1343 | foundation | PARTIALLY_REVIEWED | LMF-15 |
| LMF-SRC-023 | next15 | 1348 | foundation | PARTIALLY_REVIEWED | LMF-15 |
| LMF-SRC-024 | liveDD | 1349 | foundation | PARTIALLY_REVIEWED | LMF-14 |
| LMF-SRC-025 | effDD | 1350 | foundation | PARTIALLY_REVIEWED | LMF-15 |
| LMF-SRC-026 | triggerState | 1352 | foundation | PARTIALLY_REVIEWED | LMF-15 |
| LMF-SRC-027 | carIdx | 1358 | foundation | PARTIALLY_REVIEWED | LMF-16 |
| LMF-SRC-028 | simulate | 1359 | foundation | PARTIALLY_REVIEWED | LMF-16 |
| LMF-SRC-029 | projectAll | 1364 | foundation | PARTIALLY_REVIEWED | LMF-16 |
| LMF-SRC-030 | tipShow | 1379 | visualization | EXCLUDED_WITH_REASON | Tooltip positioning |
| LMF-SRC-031 | tipHide | 1385 | visualization | EXCLUDED_WITH_REASON | Tooltip visibility |
| LMF-SRC-032 | niceStep | 1387 | visualization | EXCLUDED_WITH_REASON | Chart axis spacing |
| LMF-SRC-033 | lineChart | 1390 | visualization | EXCLUDED_WITH_REASON | SVG coordinate transforms and interactive chart only; missing data gaps retained |
| LMF-SRC-034 | donut | 1450 | visualization | EXCLUDED_WITH_REASON | Visual segment geometry only; positive-only rendering not canonical financial aggregation |
| LMF-SRC-035 | gauge | 1457 | visualization | EXCLUDED_WITH_REASON | Drawdown presentation only; threshold policy belongs to LMF-15 |
| LMF-SRC-036 | lines | 1476 | document/finance | PARTIALLY_REVIEWED | DOC-01 |
| LMF-SRC-037 | clean | 1483 | document/finance | PARTIALLY_REVIEWED | DOC-05 |
| LMF-SRC-038 | parse | 1499 | document/finance | PARTIALLY_REVIEWED | DOC-02 |
| LMF-SRC-039 | hash | 1544 | document/finance | PARTIALLY_REVIEWED | DOC-05 |
| LMF-SRC-040 | categorize | 1569 | document/finance | PARTIALLY_REVIEWED | DOC-06 |
| LMF-SRC-041 | plans | 1576 | document/finance | PARTIALLY_REVIEWED | DOC-06/LMF-11 |
| LMF-SRC-042 | pages | 1594 | document/finance | PARTIALLY_REVIEWED | DOC-01 |
| LMF-SRC-043 | cat | 1609 | document/finance | PARTIALLY_REVIEWED | DOC-04 |
| LMF-SRC-044 | trade | 1623 | document/finance | PARTIALLY_REVIEWED | DOC-04 |
| LMF-SRC-045 | parse | 1629 | document/finance | PARTIALLY_REVIEWED | DOC-03 |
| LMF-SRC-046 | srcDesc | 1713 | document/finance | PARTIALLY_REVIEWED | LMF-06 |
| LMF-SRC-047 | fc | 1731 | document/finance | PARTIALLY_REVIEWED | LMF-06 |
| LMF-SRC-048 | movTrade | 1751 | document/finance | PARTIALLY_REVIEWED | DOC-04 |
| LMF-SRC-049 | cleanImp | 1755 | document/finance | PARTIALLY_REVIEWED | DOC-05/LMF-07 |
| LMF-SRC-050 | cleanBusta | 1771 | document/finance | PARTIALLY_REVIEWED | LMF-03/DOC-07 |
| LMF-SRC-051 | persistImp | 1784 | document/finance | PARTIALLY_REVIEWED | DOC-05/LMF-06 |
| LMF-SRC-052 | saveImpFolder | 1789 | document/finance | PARTIALLY_REVIEWED | PL-01/DOC-05 |
| LMF-SRC-053 | loadImpFolder | 1796 | document/finance | PARTIALLY_REVIEWED | BR-20/DOC-05 |
| LMF-SRC-054 | mergeStmts | 1806 | document/finance | PARTIALLY_REVIEWED | DOC-05 |
| LMF-SRC-055 | movs | 1815 | document/finance | PARTIALLY_REVIEWED | LMF-07 |
| LMF-SRC-056 | fullMonths | 1829 | document/finance | PARTIALLY_REVIEWED | LMF-05 |
| LMF-SRC-057 | monthStats | 1841 | document/finance | PARTIALLY_REVIEWED | LMF-07/08 |
| LMF-SRC-058 | trHoldings | 1872 | document/finance | PARTIALLY_REVIEWED | DOC-04 |
| LMF-SRC-059 | quoteEur | 1881 | document/finance | PARTIALLY_REVIEWED | LMF-14 |
| LMF-SRC-060 | reg | 1882 | document/finance | PARTIALLY_REVIEWED | DOC-08/LMF-06 |
| LMF-SRC-061 | qtyOf | 1933 | document/finance | PARTIALLY_REVIEWED | LMF-06/LMF-14 |
| LMF-SRC-062 | bindAssets | 1935 | document/finance | PARTIALLY_REVIEWED | LMF-06 |
| LMF-SRC-063 | incObs | 1938 | document/finance | PARTIALLY_REVIEWED | DOC-08/LMF-04/LMF-06 |
| LMF-SRC-064 | reliab | 1958 | document/finance | PARTIALLY_REVIEWED | LMF-06 |
| LMF-SRC-065 | regTodo | 1965 | document/finance | PARTIALLY_REVIEWED | LMF-06/LMF-17 |
| LMF-SRC-066 | addObservation | 1975 | document/finance | PARTIALLY_REVIEWED | LMF-06 |
| LMF-SRC-067 | confirmValue | 1984 | document/finance | PARTIALLY_REVIEWED | LMF-06 |
| LMF-SRC-068 | useVerified | 1985 | document/finance | PARTIALLY_REVIEWED | LMF-06 |
| LMF-SRC-069 | linkSource | 1986 | document/finance | PARTIALLY_REVIEWED | LMF-06 |
| LMF-SRC-070 | openSourceDetail | 1989 | document/finance | PARTIALLY_REVIEWED | LMF-06 |
| LMF-SRC-071 | regSnap | 1993 | document/finance | PARTIALLY_REVIEWED | LMF-06/DOC-08 |
| LMF-SRC-072 | chgBegin | 2001 | document/finance | PARTIALLY_REVIEWED | LMF-06 |
| LMF-SRC-073 | chgEnd | 2002 | document/finance | PARTIALLY_REVIEWED | LMF-06 |
| LMF-SRC-074 | compFromDesc | 2019 | document/finance | PARTIALLY_REVIEWED | LMF-04 |
| LMF-SRC-075 | stipList | 2025 | document/finance | PARTIALLY_REVIEWED | LMF-04/LMF-09 |
| LMF-SRC-076 | salary | 2037 | document/finance | PARTIALLY_REVIEWED | LMF-09 |
| LMF-SRC-077 | salaryLate | 2057 | document/finance | PARTIALLY_REVIEWED | LMF-09/LMF-17 |
| LMF-SRC-078 | dataEnd | 2063 | document/finance | PARTIALLY_REVIEWED | LMF-05 |
| LMF-SRC-079 | incomeCal | 2064 | document/finance | PARTIALLY_REVIEWED | LMF-09 |
| LMF-SRC-080 | protocol | 2077 | document/finance | PARTIALLY_REVIEWED | LMF-10 |
| LMF-SRC-081 | measuredSaving | 2084 | document/finance | PARTIALLY_REVIEWED | LMF-08 |
| LMF-SRC-082 | docPeriod | 2107 | document/finance | PARTIALLY_REVIEWED | DOC-07 |
| LMF-SRC-083 | periodBlock | 2119 | document/finance | PARTIALLY_REVIEWED | DOC-07/LMF-05 |
| LMF-SRC-084 | explicitComp | 2128 | document/finance | PARTIALLY_REVIEWED | LMF-04 |
| LMF-SRC-085 | payMatch | 2131 | document/finance | PARTIALLY_REVIEWED | DOC-09 |
| LMF-SRC-086 | reconRow | 2145 | document/finance | PARTIALLY_REVIEWED | DOC-09 |
| LMF-SRC-087 | reconAll | 2162 | document/finance | PARTIALLY_REVIEWED | DOC-09 |
| LMF-SRC-088 | invciv | 2168 | document/finance | PARTIALLY_REVIEWED | LMF-09/LMF-05 |
| LMF-SRC-089 | bpGaps | 2174 | document/finance | PARTIALLY_REVIEWED | LMF-05 |
| LMF-SRC-090 | confirmBusta | 2181 | document/finance | PARTIALLY_REVIEWED | LMF-03 |
| LMF-SRC-091 | addScript | 2189 | document/finance | PARTIALLY_REVIEWED | LMF-01 |
| LMF-SRC-092 | pdfLib | 2190 | document/finance | PARTIALLY_REVIEWED | LMF-01 |
| LMF-SRC-093 | openPdf | 2200 | document/finance | PARTIALLY_REVIEWED | LMF-01 |
| LMF-SRC-094 | b64bytes | 2201 | document/finance | PARTIALLY_REVIEWED | LMF-01 |
| LMF-SRC-095 | deskBytes | 2202 | document/finance | PARTIALLY_REVIEWED | LMF-01 |
| LMF-SRC-096 | sampleLimits | 2209 | document/finance | PARTIALLY_REVIEWED | LMF-19 |
| LMF-SRC-097 | importBP | 2216 | document/finance | PARTIALLY_REVIEWED | DOC-05 |
| LMF-SRC-098 | importTR | 2233 | document/finance | PARTIALLY_REVIEWED | DOC-05 |
| LMF-SRC-099 | renderPdfImages | 2257 | document/finance | PARTIALLY_REVIEWED | DOC-07 |
| LMF-SRC-100 | validateBusta | 2267 | document/finance | PARTIALLY_REVIEWED | DOC-07 |
| LMF-SRC-101 | importBusta | 2281 | document/finance | PARTIALLY_REVIEWED | DOC-07 |
| LMF-SRC-102 | aiCategorize | 2304 | document/finance | PARTIALLY_REVIEWED | LMF-07 |
| LMF-SRC-103 | vCash | 2329 | finance/document | PARTIALLY_REVIEWED | LMF-08 |
| LMF-SRC-104 | docCoverage | 2373 | finance/document | PARTIALLY_REVIEWED | LMF-05 |
| LMF-SRC-105 | covBox | 2375 | finance/document | PARTIALLY_REVIEWED | LMF-05 |
| LMF-SRC-106 | c1Box | 2383 | finance/document | PARTIALLY_REVIEWED | LMF-07 |
| LMF-SRC-107 | merchant | 2410 | finance/document | PARTIALLY_REVIEWED | LMF-07 |
| LMF-SRC-108 | c2Box | 2419 | finance/document | PARTIALLY_REVIEWED | LMF-10 |
| LMF-SRC-109 | c3Box | 2431 | finance/document | PARTIALLY_REVIEWED | LMF-11 |
| LMF-SRC-110 | c6Box | 2441 | finance/document | PARTIALLY_REVIEWED | LMF-08 |
| LMF-SRC-111 | mvBox | 2449 | finance/document | PARTIALLY_REVIEWED | LMF-07 |
| LMF-SRC-112 | mvListHtml | 2462 | finance/document | PARTIALLY_REVIEWED | LMF-07 |
| LMF-SRC-113 | salChart | 2473 | finance/document | PARTIALLY_REVIEWED | LMF-09 |
| LMF-SRC-114 | rateChart | 2480 | finance/document | PARTIALLY_REVIEWED | LMF-08 |
| LMF-SRC-115 | bustaFromForm | 2491 | finance/document | PARTIALLY_REVIEWED | LMF-03/DOC-07 |
| LMF-SRC-116 | recDetail | 2503 | finance/document | PARTIALLY_REVIEWED | LMF-04/DOC-09 |
| LMF-SRC-117 | recBox | 2521 | finance/document | PARTIALLY_REVIEWED | LMF-04/DOC-09 |
| LMF-SRC-118 | merchKey | 2584 | finance/document | PARTIALLY_REVIEWED | LMF-11 |
| LMF-SRC-119 | subs | 2589 | finance/document | PARTIALLY_REVIEWED | LMF-11 |
| LMF-SRC-120 | cashWeeks | 2611 | finance/document | PARTIALLY_REVIEWED | LMF-11 |
| LMF-SRC-121 | carFund | 2624 | finance/document | PARTIALLY_REVIEWED | LMF-16 |
| LMF-SRC-122 | credStats | 2633 | finance/document | PARTIALLY_REVIEWED | LMF-12 |
| LMF-SRC-123 | interest | 2636 | finance/document | PARTIALLY_REVIEWED | LMF-12 |
| LMF-SRC-124 | leave | 2649 | finance/document | PARTIALLY_REVIEWED | LMF-13 |
| LMF-SRC-125 | newPlans | 2659 | finance/document | PARTIALLY_REVIEWED | LMF-11/17 |
| LMF-SRC-126 | payday | 2662 | finance/document | PARTIALLY_REVIEWED | LMF-09/10/17 |
| LMF-SRC-127 | docKind | 2737 | finance/document | PARTIALLY_REVIEWED | LMF-01 |
| LMF-SRC-128 | docStatus | 2741 | finance/document | PARTIALLY_REVIEWED | LMF-01 |
| LMF-SRC-129 | docDetect | 2750 | finance/document | PARTIALLY_REVIEWED | LMF-01 |
| LMF-SRC-130 | docImport | 2758 | finance/document | PARTIALLY_REVIEWED | LMF-01 |
| LMF-SRC-131 | regLoadLocal | 2772 | finance/document | PARTIALLY_REVIEWED | LMF-01 |
| LMF-SRC-132 | regLoad | 2774 | finance/document | PARTIALLY_REVIEWED | LMF-01/BR-20 |
| LMF-SRC-133 | regSave | 2775 | finance/document | PARTIALLY_REVIEWED | LMF-01 |
| LMF-SRC-134 | regMark | 2781 | finance/document | PARTIALLY_REVIEWED | LMF-01/DOC-05 |
| LMF-SRC-135 | scanDocs | 2782 | finance/document | PARTIALLY_REVIEWED | LMF-01 |
| LMF-SRC-136 | e1Months | 2813 | assistant/workflow | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-137 | askTools | 2825 | assistant/workflow | PARTIALLY_REVIEWED | LMF-19 |
| LMF-SRC-138 | askSend | 2853 | assistant/workflow | PARTIALLY_REVIEWED | LMF-19 |
| LMF-SRC-139 | todoBox | 2882 | assistant/workflow | PARTIALLY_REVIEWED | LMF-17 |
| LMF-SRC-140 | vAlerts | 2888 | assistant/workflow | PARTIALLY_REVIEWED | LMF-17 |
| LMF-SRC-141 | sheetHtml | 2901 | assistant/workflow | PARTIALLY_REVIEWED | LMF-17 |
| LMF-SRC-142 | sheetOpen | 2922 | assistant/workflow | EXCLUDED_WITH_REASON | DOM modal opening and focus |
| LMF-SRC-143 | sheetClose | 2928 | assistant/workflow | EXCLUDED_WITH_REASON | DOM modal closing and focus |
| LMF-SRC-144 | sheetBind | 2934 | assistant/workflow | PARTIALLY_REVIEWED | PL-01 |
| LMF-SRC-145 | ntfList | 2941 | assistant/workflow | PARTIALLY_REVIEWED | LMF-17/MOB-10 |
| LMF-SRC-146 | payBox | 2944 | assistant/workflow | PARTIALLY_REVIEWED | LMF-10 |
| LMF-SRC-147 | leaveBox | 2953 | assistant/workflow | PARTIALLY_REVIEWED | LMF-13 |
| LMF-SRC-148 | subsBox | 2969 | assistant/workflow | PARTIALLY_REVIEWED | LMF-11 |
| LMF-SRC-149 | cashBox | 2983 | assistant/workflow | PARTIALLY_REVIEWED | LMF-10 |
| LMF-SRC-150 | carBox | 2996 | assistant/workflow | PARTIALLY_REVIEWED | LMF-16 |
| LMF-SRC-151 | d4Box | 3011 | assistant/workflow | PARTIALLY_REVIEWED | LMF-12 |
| LMF-SRC-152 | credBox | 3023 | assistant/workflow | PARTIALLY_REVIEWED | LMF-12 |
| LMF-SRC-153 | scanBox | 3043 | assistant/workflow | PARTIALLY_REVIEWED | LMF-01 |
| LMF-SRC-154 | bustaReview | 3060 | assistant/workflow | PARTIALLY_REVIEWED | LMF-03/DOC-07 |
| LMF-SRC-155 | importBox | 3079 | assistant/workflow | PARTIALLY_REVIEWED | LMF-01 |
| LMF-SRC-156 | archiveBox | 3087 | assistant/workflow | PARTIALLY_REVIEWED | LMF-01 |
| LMF-SRC-157 | reportBox | 3101 | assistant/workflow | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-158 | filesBox | 3111 | assistant/workflow | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-159 | dataBox | 3122 | assistant/workflow | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-160 | chgLink | 3138 | assistant/workflow | PARTIALLY_REVIEWED | LMF-06 |
| LMF-SRC-161 | vDocs | 3140 | assistant/workflow | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-162 | vChat | 3148 | assistant/workflow | PARTIALLY_REVIEWED | LMF-19 |
| LMF-SRC-163 | askBox | 3153 | assistant/workflow | PARTIALLY_REVIEWED | LMF-19 |
| LMF-SRC-164 | paintChat | 3165 | assistant/workflow | EXCLUDED_WITH_REASON | Chat presentation and control state |
| LMF-SRC-165 | paintBubble | 3174 | assistant/workflow | EXCLUDED_WITH_REASON | Chat text rendering |
| LMF-SRC-166 | credEdit | 3178 | assistant/workflow | PARTIALLY_REVIEWED | LMF-12 |
| LMF-SRC-167 | parseRoute | 3229 | navigation/planning | EXCLUDED_WITH_REASON | Client hash route parsing |
| LMF-SRC-168 | setHash | 3236 | navigation/planning | EXCLUDED_WITH_REASON | Browser navigation history |
| LMF-SRC-169 | go | 3243 | navigation/planning | PARTIALLY_REVIEWED | PL-01 |
| LMF-SRC-170 | ovCloseAll | 3263 | navigation/planning | EXCLUDED_WITH_REASON | Close overlays |
| LMF-SRC-171 | ovDone | 3265 | navigation/planning | EXCLUDED_WITH_REASON | Browser overlay history |
| LMF-SRC-172 | onHash | 3269 | navigation/planning | EXCLUDED_WITH_REASON | Hash navigation |
| LMF-SRC-173 | applyView | 3277 | navigation/planning | PARTIALLY_REVIEWED | PL-01 |
| LMF-SRC-174 | routeInit | 3291 | navigation/planning | EXCLUDED_WITH_REASON | Client route bootstrap and legacy tab preference |
| LMF-SRC-175 | shell | 3298 | navigation/planning | EXCLUDED_WITH_REASON | Page shell rendering |
| LMF-SRC-176 | paintNav | 3304 | navigation/planning | EXCLUDED_WITH_REASON | Navigation presentation consumes shared alert state |
| LMF-SRC-177 | cfgSummary | 3312 | navigation/planning | PARTIALLY_REVIEWED | PL-01 |
| LMF-SRC-178 | paintHeader | 3318 | navigation/planning | EXCLUDED_WITH_REASON | Header presentation |
| LMF-SRC-179 | toast | 3324 | navigation/planning | EXCLUDED_WITH_REASON | Transient client feedback |
| LMF-SRC-180 | render | 3329 | navigation/planning | PARTIALLY_REVIEWED | PL-01 |
| LMF-SRC-181 | softRender | 3344 | navigation/planning | EXCLUDED_WITH_REASON | DOM refresh avoiding focused input |
| LMF-SRC-182 | bigMoney | 3357 | navigation/planning | EXCLUDED_WITH_REASON | Formatted display markup |
| LMF-SRC-183 | crossDate | 3359 | navigation/planning | PARTIALLY_REVIEWED | LMF-16 |
| LMF-SRC-184 | vHome | 3360 | navigation/planning | PARTIALLY_REVIEWED | LMF-16 |
| LMF-SRC-185 | roadNotes | 3424 | navigation/planning | PARTIALLY_REVIEWED | LMF-16 |
| LMF-SRC-186 | drawRoad | 3430 | navigation/planning | PARTIALLY_REVIEWED | LMF-16 |
| LMF-SRC-187 | goalsHtml | 3454 | navigation/planning | PARTIALLY_REVIEWED | LMF-16 |
| LMF-SRC-188 | nextPacHtml | 3478 | navigation/planning | PARTIALLY_REVIEWED | LMF-15 |
| LMF-SRC-189 | histData | 3489 | navigation/planning | PARTIALLY_REVIEWED | BR-11 |
| LMF-SRC-190 | histChart | 3493 | navigation/planning | PARTIALLY_REVIEWED | BR-11 |
| LMF-SRC-191 | xetraState | 3506 | navigation/planning | PARTIALLY_REVIEWED | LMF-14 |
| LMF-SRC-192 | srcLine | 3514 | navigation/planning | PARTIALLY_REVIEWED | LMF-14 |
| LMF-SRC-193 | vInv | 3520 | navigation/planning | PARTIALLY_REVIEWED | LMF-15 |
| LMF-SRC-194 | vMkt | 3525 | navigation/planning | PARTIALLY_REVIEWED | LMF-14 |
| LMF-SRC-195 | etfCard | 3545 | navigation/planning | PARTIALLY_REVIEWED | LMF-14 |
| LMF-SRC-196 | ddBlock | 3572 | navigation/planning | PARTIALLY_REVIEWED | LMF-14 |
| LMF-SRC-197 | sparkChart | 3577 | navigation/planning | PARTIALLY_REVIEWED | LMF-14 |
| LMF-SRC-198 | trigBox | 3588 | navigation/planning | PARTIALLY_REVIEWED | LMF-15 |
| LMF-SRC-199 | budgetBox | 3600 | navigation/planning | PARTIALLY_REVIEWED | LMF-15 |
| LMF-SRC-200 | vPac | 3631 | navigation/planning | PARTIALLY_REVIEWED | LMF-15 |
| LMF-SRC-201 | pacBars | 3694 | navigation/planning | PARTIALLY_REVIEWED | LMF-15 |
| LMF-SRC-202 | barChart | 3702 | navigation/planning | EXCLUDED_WITH_REASON | SVG bars and interactions only; suppresses nonpositive values, not canonical aggregation |
| LMF-SRC-203 | vGoal | 3735 | navigation/planning | PARTIALLY_REVIEWED | LMF-16 |
| LMF-SRC-204 | savePanel | 3771 | navigation/planning | PARTIALLY_REVIEWED | LMF-16 |
| LMF-SRC-205 | paintGoal | 3785 | navigation/planning | PARTIALLY_REVIEWED | LMF-16 |
| LMF-SRC-206 | syncText | 3813 | events/provenance/persistence | PARTIALLY_REVIEWED | PL-01 |
| LMF-SRC-207 | sanitize | 3818 | events/provenance/persistence | PARTIALLY_REVIEWED | PL-01/BR-09 |
| LMF-SRC-208 | setPath | 3827 | events/provenance/persistence | PARTIALLY_REVIEWED | PL-01/BR-09 |
| LMF-SRC-209 | onBind | 3834 | events/provenance/persistence | PARTIALLY_REVIEWED | BR-09/LMF-16 |
| LMF-SRC-210 | onSlider | 3855 | events/provenance/persistence | PARTIALLY_REVIEWED | LMF-16 |
| LMF-SRC-211 | routeClick | 3862 | events/provenance/persistence | PARTIALLY_REVIEWED | PL-01 |
| LMF-SRC-212 | bindEvents | 3868 | events/provenance/persistence | PARTIALLY_REVIEWED | LMF-07/10/15/17 |
| LMF-SRC-213 | filterVoci | 3931 | events/provenance/persistence | EXCLUDED_WITH_REASON | Client-only filtering of visible DOM rows |
| LMF-SRC-214 | showReceipt | 3938 | events/provenance/persistence | EXCLUDED_WITH_REASON | Displays supplied receipt DTO, no persistence or execution proof |
| LMF-SRC-215 | closeReceipt | 3949 | events/provenance/persistence | EXCLUDED_WITH_REASON | Receipt overlay closure |
| LMF-SRC-216 | receiptRata | 3953 | events/provenance/persistence | PARTIALLY_REVIEWED | LMF-15 |
| LMF-SRC-217 | relBar | 4075 | events/provenance/persistence | PARTIALLY_REVIEWED | LMF-06 |
| LMF-SRC-218 | relBox | 4080 | events/provenance/persistence | PARTIALLY_REVIEWED | LMF-06 |
| LMF-SRC-219 | chgBox | 4086 | events/provenance/persistence | PARTIALLY_REVIEWED | LMF-06 |
| LMF-SRC-220 | obsTable | 4098 | events/provenance/persistence | PARTIALLY_REVIEWED | LMF-06 |
| LMF-SRC-221 | updForm | 4104 | events/provenance/persistence | PARTIALLY_REVIEWED | LMF-06 |
| LMF-SRC-222 | voceDetail | 4113 | events/provenance/persistence | PARTIALLY_REVIEWED | LMF-06/LMF-14 |
| LMF-SRC-223 | sumLine | 4144 | events/provenance/persistence | PARTIALLY_REVIEWED | BR-11 |
| LMF-SRC-224 | vFonti | 4145 | events/provenance/persistence | PARTIALLY_REVIEWED | LMF-06 |
| LMF-SRC-225 | lvLegend | 4184 | events/provenance/persistence | PARTIALLY_REVIEWED | LMF-06 |
| LMF-SRC-226 | voceEdit | 4186 | events/provenance/persistence | PARTIALLY_REVIEWED | LMF-06 |
| LMF-SRC-227 | fonteSubmit | 4210 | events/provenance/persistence | PARTIALLY_REVIEWED | LMF-06 |
| LMF-SRC-228 | normPerm | 4225 | events/provenance/persistence | PARTIALLY_REVIEWED | PL-01 |
| LMF-SRC-229 | sh | 4232 | events/provenance/persistence | PARTIALLY_REVIEWED | PL-01 |
| LMF-SRC-230 | resolveFolder | 4233 | events/provenance/persistence | PARTIALLY_REVIEWED | PL-01 |
| LMF-SRC-231 | curlErr | 4243 | events/provenance/persistence | PARTIALLY_REVIEWED | LMF-14 |
| LMF-SRC-232 | curlJSON | 4244 | events/provenance/persistence | PARTIALLY_REVIEWED | LMF-14 |
| LMF-SRC-233 | cached | 4252 | events/provenance/persistence | PARTIALLY_REVIEWED | LMF-14 |
| LMF-SRC-234 | tgNum | 4259 | events/provenance/persistence | PARTIALLY_REVIEWED | LMF-14 |
| LMF-SRC-235 | fetchYahoo | 4261 | events/provenance/persistence | PARTIALLY_REVIEWED | LMF-14 |
| LMF-SRC-236 | fetchTradegate | 4274 | events/provenance/persistence | PARTIALLY_REVIEWED | LMF-14 |
| LMF-SRC-237 | fetchTwelve | 4282 | events/provenance/persistence | PARTIALLY_REVIEWED | LMF-14 |
| LMF-SRC-238 | fetchFx | 4289 | events/provenance/persistence | PARTIALLY_REVIEWED | LMF-14 |
| LMF-SRC-239 | toEur | 4290 | events/provenance/persistence | PARTIALLY_REVIEWED | LMF-14 |
| LMF-SRC-240 | getQuote | 4291 | events/provenance/persistence | PARTIALLY_REVIEWED | LMF-14 |
| LMF-SRC-241 | applyQuotes | 4303 | events/provenance/persistence | PARTIALLY_REVIEWED | LMF-14 |
| LMF-SRC-242 | refreshMarket | 4304 | events/provenance/persistence | PARTIALLY_REVIEWED | LMF-14 |
| LMF-SRC-243 | parseCSV | 4321 | events/provenance/persistence | PARTIALLY_REVIEWED | BR-11 |
| LMF-SRC-244 | loadFolder | 4325 | events/provenance/persistence | PARTIALLY_REVIEWED | BR-20/PL-01 |
| LMF-SRC-245 | listReports | 4338 | events/provenance/persistence | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-246 | writeObsFile | 4353 | events/provenance/persistence | PARTIALLY_REVIEWED | LMF-06 |
| LMF-SRC-247 | loadObsFile | 4365 | events/provenance/persistence | PARTIALLY_REVIEWED | LMF-06/BR-20 |
| LMF-SRC-248 | writeHist | 4370 | events/provenance/persistence | PARTIALLY_REVIEWED | BR-11/LMF-16 |
| LMF-SRC-249 | saveFolder | 4376 | events/provenance/persistence | PARTIALLY_REVIEWED | PL-01/LMF-18 |
| LMF-SRC-250 | saveFolderSoon | 4390 | events/provenance/persistence | PARTIALLY_REVIEWED | PL-01 |
| LMF-SRC-251 | drawIcon | 4395 | alerts/configuration | EXCLUDED_WITH_REASON | Canvas application icon rendering |
| LMF-SRC-252 | showWin | 4407 | alerts/configuration | EXCLUDED_WITH_REASON | Desktop window focus |
| LMF-SRC-253 | updateDesk | 4408 | alerts/configuration | PARTIALLY_REVIEWED | PL-01 |
| LMF-SRC-254 | notify | 4417 | alerts/configuration | PARTIALLY_REVIEWED | LMF-17 |
| LMF-SRC-255 | checkNotify | 4418 | alerts/configuration | PARTIALLY_REVIEWED | LMF-17 |
| LMF-SRC-256 | cfgSteps | 4435 | alerts/configuration | PARTIALLY_REVIEWED | PL-01 |
| LMF-SRC-257 | cfStep | 4451 | alerts/configuration | EXCLUDED_WITH_REASON | Configuration step markup |
| LMF-SRC-258 | cfSum | 4454 | alerts/configuration | PARTIALLY_REVIEWED | PL-01 |
| LMF-SRC-259 | cfRes | 4459 | alerts/configuration | EXCLUDED_WITH_REASON | Configuration status markup |
| LMF-SRC-260 | cfTestTable | 4460 | alerts/configuration | PARTIALLY_REVIEWED | PL-01 |
| LMF-SRC-261 | cfgHtml | 4471 | alerts/configuration | PARTIALLY_REVIEWED | PL-01 |
| LMF-SRC-262 | cfgPaint | 4533 | alerts/configuration | EXCLUDED_WITH_REASON | Configuration modal repaint |
| LMF-SRC-263 | cfgStatus | 4541 | alerts/configuration | EXCLUDED_WITH_REASON | Configuration status presentation |
| LMF-SRC-264 | trapTab | 4547 | alerts/configuration | EXCLUDED_WITH_REASON | Keyboard accessibility |
| LMF-SRC-265 | cfgOpen | 4552 | alerts/configuration | PARTIALLY_REVIEWED | PL-01 |
| LMF-SRC-266 | cfgScroll | 4561 | alerts/configuration | EXCLUDED_WITH_REASON | Configuration scroll positioning |
| LMF-SRC-267 | cfgClose | 4565 | alerts/configuration | PARTIALLY_REVIEWED | PL-01 |
| LMF-SRC-268 | rpOpts | 4617 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-269 | rpKeep | 4630 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-270 | rpPeriod | 4639 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-271 | rpBars | 4648 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-272 | rpLines | 4663 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-273 | rpProg | 4676 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-274 | goalStatus | 4685 | reporting | PARTIALLY_REVIEWED | LMF-16/18 |
| LMF-SRC-275 | rpSecPat | 4700 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-276 | rpSecObj | 4725 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-277 | rpSecPac | 4736 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-278 | rpSecMkt | 4751 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-279 | rpSecInc | 4762 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-280 | rpSecExp | 4792 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-281 | rpSecSav | 4835 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-282 | rpSecCar | 4851 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-283 | rpSecCred | 4858 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-284 | rpSecInt | 4864 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-285 | rpSecPay | 4871 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-286 | rpSecMov | 4876 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-287 | rpModel | 4885 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-288 | rpTag | 4924 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-289 | rpCellH | 4925 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-290 | rpBlockH | 4926 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-291 | rpBody | 4939 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-292 | rpDoc | 4951 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-293 | rpMd | 4957 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-294 | rpTables | 4982 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-295 | rpJson | 5000 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-296 | crc32 | 5010 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-297 | zipStore | 5011 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-298 | u8b64 | 5029 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-299 | rpFile | 5031 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-300 | rpStep | 5052 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-301 | rpHtml | 5055 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-302 | rpPaint | 5103 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-303 | rpOpen | 5108 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-304 | rpClose | 5116 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-305 | rpMsg | 5121 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-306 | rpUnprint | 5122 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-307 | rpCssOnce | 5123 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-308 | rpDownload | 5124 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-309 | rpFree | 5135 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-310 | rpWrite | 5136 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-311 | rpBind | 5175 | reporting | PARTIALLY_REVIEWED | LMF-18 |
| LMF-SRC-312 | startAuto | 5197 | lifecycle | PARTIALLY_REVIEWED | LMF-14/17 |
| LMF-SRC-313 | requestPermissions | 5210 | lifecycle | PARTIALLY_REVIEWED | PL-01/LMF-17 |
| LMF-SRC-314 | deactivate | 5221 | lifecycle | PARTIALLY_REVIEWED | PL-01/LMF-17 |
| LMF-SRC-315 | boot | 5227 | lifecycle | PARTIALLY_REVIEWED | PL-01 |

## Persistence and migration semantic increment
Source body spans inspected with literal redaction; spans may include adjacent statements, therefore retain PARTIALLY_REVIEWED until syntax-aware boundaries and complete behavior checked.

| Symbol | Rule | Canonical behavior / historical defect |
|---|---|---|
| parseIt | LMF-02 | Locale-specific parsing; reject partial numeric input, require explicit scale; historical permissive parse not canonical |
| cleanAsset | BR-09/LMF-06 | Typed asset identity, category, instrument and provenance; do not infer liquidity or silently zero unknown values |
| migrate | BR-02/LMF-06/LMF-17 | Versioned allowlisted migration; unify delivery history and privacy preferences; reject unknown schema, preserve source values without seeded personal defaults |
| defLink | LMF-06 | Historical name-derived source hints only; require explicit owner/account mapping and review |
| toV10 | LMF-06/LMF-12 | Migrate legacy balance/quantity into observations and retain total; unresolved receivable differences require review, never fabricate a claim |
| loadInitial | BR-20/LMF-06 | Select valid versioned state; timestamps alone insufficient for conflict resolution |
| saveMkt | LMF-14 | Cache quotes and FX separately from verified ledger; preserve timestamp and stale state |
| snap | BR-11/LMF-16 | Daily snapshot keyed by owner/date/scope, replace same-day projection only with revision history |
| persist | BR-20/LMF-06 | Mutation invalidates derived values and triggers snapshot; canonical transaction and outbox rather than silent local save |
| exportState | LMF-18/PL-01 | Explicitly authorized versioned export; full clone not default report |
| prevSnap | BR-11 | Select strictly earlier dated snapshot; missing remains null |
| cleanImp | DOC-05/LMF-07 | Normalize statements and movements with bounded schema; retain valid overrides; no silent defaults for required fields |
| cleanBusta | LMF-03/DOC-07 | Payroll legacy normalization and confirmation state; do not collapse employer/payment kind into month ID |
| persistImp | DOC-05/LMF-06 | Invalidate movement and observation caches on import; atomic evidence and review persistence |
| saveImpFolder | PL-01/DOC-05 | Separate movement/payroll backup components; canonical private manifest and atomic publication |
| loadImpFolder | BR-20/DOC-05 | Merge preserving local overrides and existing records; divergent same-ID versions need explicit conflicts |
| mergeStmts | DOC-05 | Merge by IDs and sort dates; IDs alone insufficient for overlap and legitimate duplicates |
| regSnap | LMF-06/DOC-08 | Snapshot chosen observation, quantity, evidence count, discrepancy and income; retain as-of revision |
| chgBegin | LMF-06 | Capture before-state once per logical import operation |
| chgEnd | LMF-06 | Diff selected source, value, quantity, discrepancy and income even if total unchanged; persist durable event rather than transient timer |
| regLoadLocal | LMF-01 | Validate versioned document registry; do not silently discard malformed persisted state |
| regLoad | LMF-01/BR-20 | Merge registry without overwriting existing entry; conflicting versions require review |
| regSave | LMF-01 | Persist document registry; server-side atomic owner-scoped metadata |
| regMark | LMF-01/DOC-05 | Record import outcome and metadata; path/mtime not identity |
| parseCSV | BR-11 | Historical snapshots parse dates and balances; strict CSV and exact money required |
| loadFolder | BR-20/PL-01 | Restore state/history/imports/observations/reports; atomic staged validation and conflicts, not timestamp-only replacement |
| listReports | LMF-18 | Bounded report listing and metadata; owner-scoped pagination and storage abstraction |
| writeObsFile | LMF-06 | Guard ownership/schema marker, export saved and derived observations separately with selected source and discrepancy |
| loadObsFile | LMF-06/BR-20 | Merge immutable observations by identity; compare payload on same ID and preserve conflicts |
| writeHist | BR-11/LMF-16 | Daily history upsert and chronological order; define consistent liquidity scope across snapshot paths |
| saveFolder | PL-01/LMF-18 | Multi-component state/observations/history/report save; require atomic manifest, checksum and rollback |
| saveFolderSoon | PL-01 | Debounce local save is implementation detail; server durability must not depend on timer |

## Provenance and reconciliation increment
Pinned monolith lines 1882–1992, 2019–2188, 4075–4224; literal-redacted inspection, partial semantic evidence only. PayMatch and reconRow bodies were obscured by redaction in this pass; prior evidence retained, no new full certification. Source-derived findings and proposed backend corrections are distinguished below.

| Symbol | Rule | Canonical behavior / correction |
|---|---|---|
| reg | DOC-08/LMF-06 | Derived observations from statements, subsequent movements, quantities and quotes; valuation effective date is older input; selection and pin invalidation; unknown must not become zero |
| qtyOf | LMF-06/LMF-14 | Instrument-scoped quantity selection; unknown distinct from zero |
| bindAssets | LMF-06 | Derived asset value is not independently persisted; canonical projection from selected observation |
| incObs | DOC-08/LMF-04/LMF-06 | Keep confirmed payroll, bank credit, report, manual and AI evidence distinct; explicit precedence, discrepancy and null when unavailable; no cross-employer aggregate by default |
| reliab | LMF-06 | Absolute-value weighted coverage by evidence tier; stale and unresolved discrepancy counts; undefined denominator and unknown exposure explicitly reported |
| regTodo | LMF-06/LMF-17 | Unresolved discrepancies, stale values and unattributed receivables become actionable records |
| addObservation | LMF-06 | Strict effective date, unit and precision; append immutable revision rather than overwrite same-day entry; invalidate pin explicitly; no fallback to current date |
| confirmValue | LMF-06 | Acknowledgement binds exact pair of conflicting observation versions |
| useVerified | LMF-06 | Pin chosen verified observation with actor/time and expiry policy; not destructive correction |
| linkSource | LMF-06 | Explicit source binding; reject conflicting ownership/account bindings rather than silently reassign |
| openSourceDetail | LMF-06 | Display navigation only; no server action needed |
| compFromDesc | LMF-04 | Explicit competence extraction versus inferred prior month must be distinguished |
| stipList | LMF-04/LMF-09 | Combine receipt evidence without amount/date-only dedup or hardcoded employers |
| salary | LMF-09 | Expected and observed amounts, regular/extra payment kinds, due state, gap and sample-based average; coverage required for missing |
| salaryLate | LMF-09/LMF-17 | Late notice only after configured due date and confirmed account coverage |
| dataEnd | LMF-05 | Latest evidence endpoint is not complete coverage |
| incomeCal | LMF-09 | Expected events versus received, actual payment date, explicit estimate, unknown extra amount |
| protocol | LMF-10 | Configurable allocations, residual transfer target and period-normalized cash limit |
| measuredSaving | LMF-08 | Observed complete-month sample or labelled estimate; no embedded personal fallback |
| docPeriod | DOC-07 | Filename/path hints not authoritative; explicit competence and payment kind |
| periodBlock | DOC-07/LMF-05 | Contradictory document period blocks acceptance; missing metadata requires review |
| explicitComp | LMF-04 | Only explicit supported description evidence; abbreviations require strict parser |
| invciv | LMF-09/LMF-05 | General recurring benefit receipt reconciliation; distinguish missing with coverage, mismatch and unknown; configurable schedule |
| relBar | LMF-06 | Display evidence coverage, not independent metric |
| relBox | LMF-06 | Display reliability and stale/discrepancy counts from canonical model |
| chgBox | LMF-06 | Display before/after selected evidence and values; unchanged total does not imply no change |
| obsTable | LMF-06 | Expose selected, pinned, excluded and conflicting observations with source and date |
| updForm | LMF-06 | Manual observation submission fields; server validates owner, kind, value and date |
| voceDetail | LMF-06/LMF-14 | Expose separate quote and quantity evidence; stale policy and discrepancy actions |
| voceEdit | LMF-06 | Source correction and pin/ack workflow; event handler boundary requires further inspection |
| fonteSubmit | LMF-06 | Validate value and date; reject direct edits to ledger-derived assets; persist observation revision |
| vFonti | LMF-06 | Central source overview and explicit evidence-level legend; configurable freshness |
| sumLine | BR-11 | Display canonical total |
| lvLegend | LMF-06 | Evidence-level definitions shared across reports and API |

P2 acceptance (proposed): immutable observation revisions; deterministic selection at explicit as-of time; two conflicting versions acknowledged only as a pair; a later revision reopens discrepancy; pin expires on qualifying new evidence; quantity without quote is unknown; older input determines valuation date; no cross-currency aggregation without FX; zero denominator yields undefined coverage; contiguous statement intervals cover a window jointly; missing income without coverage is unknown; split receipts and multiple employers cannot reuse movement IDs. No personal defaults or records.

## Alerts and read-only assistant increment
Pinned monolith lines 2659–2736, 2813–2943, 4417–4434, 5197–5226. Literal-redacted body inspection; partial evidence.

| Symbol | Rule | Canonical behavior / correction |
|---|---|---|
| newPlans | LMF-11/17 | Recent detected installments; exclude already closed plans; evidence freshness and configurable window |
| payday | LMF-09/10/17 | Payment-month checklist and applicable steps; distinguish observed receipt and estimated target; no automated money movement |
| e1Months | LMF-18 | Bounded recent-period selection; explicit clock |
| askTools | LMF-19 | Six read-only tool families: portfolio/evidence, income, expenses, movement search, payroll, plan/projections; bounded results, typed period and account filters, data minimization |
| askSend | LMF-19 | Bounded question/history, single active request, cancellation, rate-limit cooldown, no cache; explicit consent and provider scope required |
| todoBox | LMF-17 | Same alert registry, bounded preview; no independent producer |
| vAlerts | LMF-17 | Same canonical alert list and counts; preferences separate |
| sheetHtml | LMF-17 | Alert count reused in menu; shortcut selection is presentation |
| ntfList | LMF-17/MOB-10 | Per-category enable and delivery history; server preference enforcement |
| notify | LMF-17 | Provider success/failure, avoid duplicate fallback on uncertain delivery; minimal payload |
| checkNotify | LMF-17 | Single delivery entry point |
| startAuto | LMF-14/17 | Permission and enable gates, refresh cadence and alert evaluation; server scheduler with distributed lock and explicit consent |
| requestPermissions | PL-01/LMF-17 | Explicit interactive permission request; no implicit grant |
| deactivate | PL-01/LMF-17 | Disable recurring work and timers; durable opt-out and cancellation semantics |

### Additional non-declaration source locators

| Locator | Symbol | Source range | Evidence |
|---|---|---|---|
| LMF-OBJ-001 | Alert.register / dirty / list | 2680–2732 | Single producer registry, cached sorted list, deterministic fallback ID; producer failure must be observable, not silently empty; duplicate producer keys rejected. |
| LMF-OBJ-002 | Alert.count / dot / banner / row | 2680–2732 | Shared list drives all presentations; no independent calculation. |
| LMF-OBJ-003 | Alert.deliver | 2680–2732 | Permission and category gate; historical per-type monthly dedup is too coarse, races possible; durable per-owner occurrence/channel key and atomic claim. |
| LMF-OBJ-004 | Five Alert.register callbacks | 2680–2732 | Cash/payroll/installments/budget/coverage/checklist, investments/PAC, reserve, documents, provenance. Resolve only on successful evidence evaluation, not failed producer. |
| LMF-OBJ-005 | askTools execute callbacks and ASK_SYS | 2819–2852 | Read-only typed evidence queries; historical static fallback, raw movement descriptions and payroll fields require minimization and explicit scope. Prompt alone is not enforcement. |

Proposed acceptance: deterministic alert identity owner+producer+subject+period; occurrence lifecycle OPEN/RESOLVED with independent delivery state; producer errors preserve last known status and expose failure; retries on transient failure only; concurrent worker dedup; category opt-out; stale/missing evidence is not a negative fact. Assistant tools enforce owner at query boundary, bounded period/row count, allowlisted typed results and provenance, no write tools, no invented values, no external processing without authorization; test malicious tool arguments and prompt injection, cancellation and limit handling. No personal literals or raw source copied. These are proposed backend requirements, not implemented features.

## Report engine semantic increment
Pinned monolith lines 4617–5196, literal-redacted inspection; partial evidence. Renderer/UI functions remain partial pending exact exclusion boundary verification.

| Symbol | Behavior / proposed correction |
|---|---|
| rpOpts | Preset complete/month/status; explicit sections, period and detail permissions; automatic status disables sensitive detail |
| rpKeep | Persist report preferences separately from export authorization |
| rpPeriod | Inclusive month filter; reject invalid calendar and inverted range instead of silent swap |
| rpBars | Renderer only; preserve missing data and signed values |
| rpLines | Renderer only; gaps must remain gaps |
| rpProg | Presentation progress from canonical target values |
| goalStatus | Reserve, scheduled PAC, target crossing and scenario sensitivity; avoid mutating global state |
| rpSecPat | Current assets with dated source, reliability and discrepancy, historical series filtered separately |
| rpSecObj | Targets, missing amounts, schedule and projected completion |
| rpSecPac | Scheduled contributions, executed and overdue, allocation and budget |
| rpSecMkt | Quote currency, freshness, provider, FX and drawdown |
| rpSecInc | Expected vs actual, reconciliation, optional payroll detail; no unverified fallback as fact |
| rpSecExp | Complete-month averages, categories, recurring commitments and cash weeks; distinguish unobserved periods |
| rpSecSav | Measured vs planned savings and scenario assumptions; selected period must match sample scope |
| rpSecCar | Dated funding target, linked assets and monthly gap |
| rpSecCred | Receivable principal, repayments, outstanding and unattributed discrepancies; redact counterparties by default |
| rpSecInt | Estimated gross/net vs observed interest, period scope |
| rpSecPay | Payment-month applicable checklist and completion |
| rpSecMov | Explicitly opted-in transaction detail, bounded rows and redaction |
| rpModel | Single report composition with generation time, section choices, coverage and privacy metadata; snapshot not live reads |
| rpTag | Render source level/date from canonical evidence |
| rpCellH | Escape content and render evidence metadata |
| rpBlockH | Render typed blocks without recalculation |
| rpBody | Shared report model, source legend and metadata; remove hardcoded identity |
| rpDoc | Standalone HTML from model |
| rpMd | Markdown from model, preserve source and table escaping |
| rpTables | Historical CSV datasets recompute live state: use same immutable snapshot for all formats; guard spreadsheet formulas |
| rpJson | Structured export of tables and sections; avoid leaking unselected totals or live global freshness |
| crc32 | Archive checksum implementation detail, not cryptographic integrity |
| zipStore | Archive assembly; use maintained library and bounded safe entry names |
| u8b64 | Transport encoding only |
| rpFile | Format dispatch and bundle composition; same immutable authorized snapshot |
| rpStep | Presentation-only wizard step |
| rpHtml | Report preview, separate current snapshot and historical period, explicit detail flags |
| rpPaint | Presentation refresh only |
| rpOpen | Presentation initialization and capability check |
| rpClose | Presentation cleanup only |
| rpMsg | Presentation feedback only |
| rpUnprint | Presentation cleanup only |
| rpCssOnce | Presentation stylesheet only |
| rpDownload | Bounded export, provider failure and cooldown; authorize at server |
| rpFree | Collision-free archive names; atomic create rather than check-then-write |
| rpWrite | Private archive publication, no overwrite, atomic storage required |
| rpBind | Event wiring for section/period/privacy preferences; verify authorization on each export |

Additional non-declaration locator LMF-OBJ-006: report privacy scrubbers, CSV cell encoder and ACT report callbacks (4617–5196). Regex redaction alone is not sufficient for free text; allowlist fields, test nested sensitive data and formula injection. Historical period applies to income/expenses/movements/history, current snapshot to assets/goals/PAC/markets; label both explicitly. No source personal literals retained.

## Financial event workflow increment
Pinned monolith lines 3178–3228, 3813–3930, 3953–4074; literal-redacted inspection; partial evidence.

| Symbol | Rule | Behavior / proposed correction |
|---|---|---|
| credEdit | LMF-12 | Validate nonnegative principal/repayment, period and status; automatic settlement on full repayment; explicit overpayment policy and append-only repayment history |
| syncText | PL-01 | Expose persistence failure separately from last successful synchronization |
| sanitize | PL-01/BR-09 | Strict calendar and instrument validation, no silent default substitution |
| setPath | PL-01/BR-09 | Replace generic field mutation with allowlisted commands and owner validation |
| onBind | BR-09/LMF-16 | Validate signed amounts, nullable fields, quantities and configuration; exact decimal precision |
| onSlider | LMF-16 | Isolated simulation, no implicit durable mutation |
| routeClick | PL-01 | Navigation can invoke commands; server authority independent of client route |
| bindEvents | LMF-07/10/15/17 | PAC completion toggles, applicable checklist, funding asset assignment, manual categorization removes AI suggestion, export preferences and freshness |
| receiptRata | LMF-15 | Display plan allocation and cumulative recorded contribution; receipt is not broker execution proof |

| Locator | Source callbacks | Rule | Behavior / proposed correction |
|---|---|---|---|
| LMF-OBJ-007 | ACT.reg, delx; bindEvents completion | LMF-15 | Record extra contribution subject to residual budget and one per month; no actual order submission; require valid instrument/date, idempotency, exact budget and explicit reversal. |
| LMF-OBJ-008 | ACT.addasset, delasset, delok | BR-01/09, LMF-06 | Create/edit/archive asset; preserve historical ledger/source references and prevent orphan records. |
| LMF-OBJ-009 | ACT.resetok, copy, import, publish | PL-01, LMF-18 | Explicit reset/import/export; stage validation, dry-run, privacy policy and rollback. |
| LMF-OBJ-010 | ACT.bustaok, delbu, delstok | DOC-05/07, LMF-03/06 | Require net and compatible period, user confirmation, before/after diff; historical replacement by employer/period and deletion by month alone risk loss; immutable revisions and exact document-to-movement links, preserve overlapping evidence. |
| LMF-OBJ-011 | ACT.aiok, aino; bindEvents category override | LMF-07 | Manual category takes precedence; accept/reject AI suggestions; bulk accept must be explicit, validate each target, preserve human override and audit. |
| LMF-OBJ-012 | ACT.usemeas, leavesave, leavedel | LMF-08/13/16 | Explicit adoption of measured savings into plan; nullable leave balances distinct from zero; preserve dated revisions and reject invalid period. |
| LMF-OBJ-013 | ACT.cradd, crdelok | LMF-12 | Receivable create and confirmed deletion; archive/reverse rather than destroy repayments; unrelated records must not receive new effective dates. |
| LMF-OBJ-014 | ACT.scanign, scanimp, scanall | LMF-01/DOC-05 | Ignore with recorded reason, single/batch import, per-document outcomes; no silent failure and no implicit payroll confirmation. |

Acceptance proposals: concurrent extra contributions cannot exceed budget; replay same command produces one ledger effect; reversal preserves history; deletion of one statement preserves movements supported by other explicit source links; different employers in same period remain isolated; AI bulk confirmation cannot overwrite newer human decisions; export/reset/restore require explicit scope and audit. No application changes, no personal literals retained. These grouped locators are not declaration counts.

## Residual declaration triage
Pinned source spans inspected with literal redaction and bounded previews. Exclusions limited to clear presentation/navigation functions; truncated or mixed bodies retained PARTIALLY_REVIEWED. Adjacent declarations/callbacks not automatically excluded. Remaining unreviewed: lineChart, donut, gauge, barChart, showReceipt, drawIcon.

| Symbol | Rule | Additional semantic evidence / proposed correction |
|---|---|---|
| catFromName | BR-09 | Name heuristic is migration hint only; unknown type requires explicit classification. |
| trHoldings | DOC-04 | Signed quantities grouped by instrument; separate purchase/sale cash, no inferred zero for incomplete opening holdings. |
| movTrade | DOC-04 | Prefer typed instrument and signed quantity; legacy description parser fallback must carry provenance. |
| quoteEur | LMF-14 | Reject unavailable price/FX; currency conversion must use dated compatible quote. |
| crossDate | LMF-16 | Target crossing excludes periods before planned expense; sustained crossing needs explicit horizon definition. |
| histData | BR-11 | Merge same-date snapshots with precedence; canonical revisions must retain both sources. |
| xetraState | LMF-14 | Weekday/time heuristic lacks holiday calendar; use venue calendar and explicit timezone. |
| refreshMarket | LMF-14 | Preserve last valid quote on failure with error/freshness; do not mark failed attempt as fresh. |
| curlJSON | LMF-14 | Use restricted HTTP adapter, no shell execution; validate provider URLs and response bounds. |
| sh | PL-01 | Desktop shell adapter excluded from backend design; use typed providers, no arbitrary command contract. |
| resolveFolder | PL-01 | Desktop filesystem path resolution not a server API; use owner-scoped storage. |
| bustaFromForm | LMF-03/DOC-07 | Nullable payroll inputs; strict amount/period validation rather than bitwise coercion. |
| recBox | LMF-04/DOC-09 | Manual matching and confirmation workflow; verify ownership, evidence and revision at command boundary. |
| scanDocs | LMF-01 | Bounded scan, per-file status and metadata; content hash rather than path/mtime identity. |
| c1Box | LMF-07 | Category means and refunds; do not treat absent coverage as zero. |
| c6Box | LMF-08 | Weighted savings ratio across observed periods; undefined with zero income. |
| rateChart | LMF-08 | Weighted ratio must come from canonical analytics, not chart computation. |
| vPac | LMF-15 | Market-value allocations when all quotes available; otherwise cost allocation separately labelled. |
| pacBars | LMF-15 | Planned vs recorded monthly/cumulative amounts; future unexecuted values null. |
| budgetBox | LMF-15 | Residual budget and same-month extra restriction. |
| savePanel | LMF-16 | Compare measured versus configured savings without mutating shared state. |
| leaveBox | LMF-13 | Hours and days conversion must use contractual work schedule, not hardcoded factor. |
| carBox | LMF-16 | Exclude protected reserve from funding candidates. |
| srcDesc | LMF-06 | Generic source labels must not substitute for actual evidence timestamp. |
| cfgClose | PL-01 | Adjacent configuration callbacks include explicit permission, provider tests, cadence and opt-out; separate locator. |
| boot | PL-01 | Capability discovery and startup snapshot; server scheduler requires authorization and idempotence. |

LMF-OBJ-015: configuration ACT callbacks (4565–4616), provider diagnostics, explicit permission, bounded refresh settings and disable path. PL-01/LMF-14/17; server adapters use allowlisted providers, never shell commands; test outcomes separate from live quote state. No execution of historical source or personal data copying.

## Residual triage closure
Six remaining presentation bodies inspected at pinned source lines 1390–1463, 3702–3734, 3938–3948 and 4395–4406. All six excluded with explicit reasons. Declaration triage now 315/315; 275 partial and 40 excluded, zero unreviewed. This is not semantic completion: syntax-aware occurrence count reconciliation, arrow functions/object methods, exact formulas and source-rule validation remain outstanding. No application changes or test execution.

## Cycle 47 — occurrence reconciliation and historical variants

At blob 3ae108a72d2bf4b0cd4589c89771e352304803b0, regex `\\bfunction\\s+([A-Za-z_$][\\w$]*)\\s*\\(` reproduces exactly 315 name/line occurrences; all 315 register rows match, zero missing/extra. 314 distinct names because parse occurs twice (including line 1629). Earlier 314 count methodology unknown; no syntax-aware claim. State unchanged: 275 PARTIALLY_REVIEWED, 40 EXCLUDED_WITH_REASON, 15 separately grouped non-declaration locators; remaining callbacks/arrow methods routed to P2–P5 via the residual register.

Eleven pinned HTML blobs compared at le-mie-finanze e74ea0b3: canonical 315 occurrences/314 names; state-free sibling 315/314; before-fix8 201/200; v3 95/95; v4 101/101; v5 104/104; v6 156/156; v7 201/200; v8 214/213; v9 256/255; v10 300/299. 22 distinct historical-only names are listed with exact variant SHA in P0_10_RESIDUAL_REGISTER.md. Six v10 functional clusters partially inspected with literal redaction: reserve/PAC scenario sensitivity and shared-state mutation (rpGoalsCalc, LMF-15/16), deferred payroll and bank-import outcomes (importScanItem, LMF-01/DOC-05/07), alerts and checklist aggregation (alerts/todo, LMF-17), bounded document listing and swallowed errors (listDocs, LMF-01), permission gating (activate, MOB-10/LMF-17), report no-overwrite publication (e1Save, LMF-18). No new rule ID established; existing contracts refined and assigned. Same-name variant bodies and non-declaration methods remain residual; no raw source or data copied. No application changes or new tests.

## Cycle 52 — P2 locator-to-contract reconciliation (sanitized register evidence only)

Code pinned 13c071dba246ef0434a6d8ade864d9788e78afd3; publication parent 428c4ed2324ad09e1f5292ed08e5bf3905c28da3 differs only in P2_PROGRESS.md. Historical locator pin and SHA as above. No sanitized monolith body identified in current generic tree; PRIVACY_INCIDENT_REVIEW.md warns of embedded private historical values. No historical HTML, financial dataset or personal repository fetched. Reopened existing literal-redacted semantic notes and DOCUMENT_SOURCE_AUDIT.md, cross-checked canonical catalog and owner-approved contracts, and inspected current generic implementation. This is NOT a fresh body review; all 275 PARTIALLY_REVIEWED and 40 EXCLUDED_WITH_REASON states remain unchanged. Exact algorithm and callback verification (especially payMatch/reconRow obscured in prior pass) requires sanitized source extract or safe structural analysis. The following 52/52 declaration locators explicitly map to LMF-04/05/06 or DOC-08/09, not exhaustive transitive dependencies. Each row is a QA obligation derived from existing audit and approved policy, not new source discovery or proof of historical implementation.

| Locator | Symbol:line | Rule hints | Consumer gate | Acceptance / unresolved verification |
|---|---|---|---|---|
| LMF-SRC-005 | cleanObs:1126 | LMF-06 | P2-C01/C05 / P3-C01 / P5-C05 | Immutable source binding, owner/unit/revision validation, replay/conflict, no silent default or replacement. |
| LMF-SRC-010 | cleanAsset:1176 | BR-09/LMF-06 | P2-C01/C05 / P3-C01 / P5-C05 | Immutable source binding, owner/unit/revision validation, replay/conflict, no silent default or replacement. |
| LMF-SRC-011 | migrate:1186 | BR-02/LMF-06/LMF-17 | P2-C01/C05 / P3-C01 / P5-C05 | Immutable source binding, owner/unit/revision validation, replay/conflict, no silent default or replacement. |
| LMF-SRC-012 | defLink:1235 | LMF-06 | P2-C01/C05 / P3-C01 / P5-C05 | Immutable source binding, owner/unit/revision validation, replay/conflict, no silent default or replacement. |
| LMF-SRC-013 | toV10:1243 | LMF-06/LMF-12 | P2-C01/C05 / P3-C01 / P5-C05 | Immutable source binding, owner/unit/revision validation, replay/conflict, no silent default or replacement. |
| LMF-SRC-014 | loadInitial:1284 | BR-20/LMF-06 | P2-C01/C05 / P3-C01 / P5-C05 | Immutable source binding, owner/unit/revision validation, replay/conflict, no silent default or replacement. |
| LMF-SRC-017 | persist:1312 | BR-20/LMF-06 | P2-C01/C05 / P3-C01 / P5-C05 | Immutable source binding, owner/unit/revision validation, replay/conflict, no silent default or replacement. |
| LMF-SRC-046 | srcDesc:1713 | LMF-06 | P2-C05/C06 / P5 consumers | Reliability, freshness, source and change read model; no independent authority; precise historical formula/callback unverified. |
| LMF-SRC-047 | fc:1731 | LMF-06 | P2-C05/C06 / P5 consumers | Reliability, freshness, source and change read model; no independent authority; precise historical formula/callback unverified. |
| LMF-SRC-051 | persistImp:1784 | DOC-05/LMF-06 | P2-C01/C05 / P3-C01 / P5-C05 | Immutable source binding, owner/unit/revision validation, replay/conflict, no silent default or replacement. |
| LMF-SRC-056 | fullMonths:1829 | LMF-05 | P2-C03/C04 / P3-C09/C10 | Coverage per account and stage; inclusive interval union, no missing-as-zero; due and receipt independent. Generic recurring benefits. |
| LMF-SRC-060 | reg:1882 | DOC-08/LMF-06 | P2-C05/C06 / P4-C01 | Reproducible selection, quantity/quote/FX lineage, older input date, unknown distinct from zero, no posting. |
| LMF-SRC-061 | qtyOf:1933 | LMF-06/LMF-14 | P2-C05/C06 / P4-C01 | Reproducible selection, quantity/quote/FX lineage, older input date, unknown distinct from zero, no posting. |
| LMF-SRC-062 | bindAssets:1935 | LMF-06 | P2-C05/C06 / P4-C01 | Reproducible selection, quantity/quote/FX lineage, older input date, unknown distinct from zero, no posting. |
| LMF-SRC-063 | incObs:1938 | DOC-08/LMF-04/LMF-06 | P2-C04/C05/C06 | Contractual expectation, confirmed payroll, bank credit and estimates distinct; conflict and missing evidence explicit. |
| LMF-SRC-064 | reliab:1958 | LMF-06 | P2-C05/C06 / P5 consumers | Reliability, freshness, source and change read model; no independent authority; precise historical formula/callback unverified. |
| LMF-SRC-065 | regTodo:1965 | LMF-06/LMF-17 | P2-C05/C06 / P5 consumers | Reliability, freshness, source and change read model; no independent authority; precise historical formula/callback unverified. |
| LMF-SRC-066 | addObservation:1975 | LMF-06 | P2-C05 | Observation revision, exact discrepancy pair and scoped time-bounded override; actor, policy, source lineage and concurrency. |
| LMF-SRC-067 | confirmValue:1984 | LMF-06 | P2-C05 | Observation revision, exact discrepancy pair and scoped time-bounded override; actor, policy, source lineage and concurrency. |
| LMF-SRC-068 | useVerified:1985 | LMF-06 | P2-C05 | Observation revision, exact discrepancy pair and scoped time-bounded override; actor, policy, source lineage and concurrency. |
| LMF-SRC-069 | linkSource:1986 | LMF-06 | P2-C05 | Observation revision, exact discrepancy pair and scoped time-bounded override; actor, policy, source lineage and concurrency. |
| LMF-SRC-070 | openSourceDetail:1989 | LMF-06 | P2-C05/C06 / P5 consumers | Reliability, freshness, source and change read model; no independent authority; precise historical formula/callback unverified. |
| LMF-SRC-071 | regSnap:1993 | LMF-06/DOC-08 | P2-C05/C06 / P4-C01 | Reproducible selection, quantity/quote/FX lineage, older input date, unknown distinct from zero, no posting. |
| LMF-SRC-072 | chgBegin:2001 | LMF-06 | P2-C05/C06 / P5 consumers | Reliability, freshness, source and change read model; no independent authority; precise historical formula/callback unverified. |
| LMF-SRC-073 | chgEnd:2002 | LMF-06 | P2-C05/C06 / P5 consumers | Reliability, freshness, source and change read model; no independent authority; precise historical formula/callback unverified. |
| LMF-SRC-074 | compFromDesc:2019 | LMF-04 | P2-C04 / P3-C10 | Explicit competence/employer/kind, unique candidate, allocations and coverage. CON-08 automation policy pending. |
| LMF-SRC-075 | stipList:2025 | LMF-04/LMF-09 | P2-C04 / P3-C10 | Explicit competence/employer/kind, unique candidate, allocations and coverage. CON-08 automation policy pending. |
| LMF-SRC-078 | dataEnd:2063 | LMF-05 | P2-C03/C04 / P3-C09/C10 | Coverage per account and stage; inclusive interval union, no missing-as-zero; due and receipt independent. Generic recurring benefits. |
| LMF-SRC-083 | periodBlock:2119 | DOC-07/LMF-05 | P2-C03/C04 / P3-C09/C10 | Coverage per account and stage; inclusive interval union, no missing-as-zero; due and receipt independent. Generic recurring benefits. |
| LMF-SRC-084 | explicitComp:2128 | LMF-04 | P2-C04 / P3-C10 | Explicit competence/employer/kind, unique candidate, allocations and coverage. CON-08 automation policy pending. |
| LMF-SRC-085 | payMatch:2131 | DOC-09 | P2-C04 / P3-C10 | Explicit competence/employer/kind, unique candidate, allocations and coverage. CON-08 automation policy pending. |
| LMF-SRC-086 | reconRow:2145 | DOC-09 | P2-C04 / P3-C10 | Explicit competence/employer/kind, unique candidate, allocations and coverage. CON-08 automation policy pending. |
| LMF-SRC-087 | reconAll:2162 | DOC-09 | P2-C04 / P3-C10 | Explicit competence/employer/kind, unique candidate, allocations and coverage. CON-08 automation policy pending. |
| LMF-SRC-088 | invciv:2168 | LMF-09/LMF-05 | P2-C03/C04 / P3-C09/C10 | Coverage per account and stage; inclusive interval union, no missing-as-zero; due and receipt independent. Generic recurring benefits. |
| LMF-SRC-089 | bpGaps:2174 | LMF-05 | P2-C03/C04 / P3-C09/C10 | Coverage per account and stage; inclusive interval union, no missing-as-zero; due and receipt independent. Generic recurring benefits. |
| LMF-SRC-104 | docCoverage:2373 | LMF-05 | P2-C03/C04 / P3-C09/C10 | Coverage per account and stage; inclusive interval union, no missing-as-zero; due and receipt independent. Generic recurring benefits. |
| LMF-SRC-105 | covBox:2375 | LMF-05 | P2-C03/C04 / P3-C09/C10 | Coverage per account and stage; inclusive interval union, no missing-as-zero; due and receipt independent. Generic recurring benefits. |
| LMF-SRC-116 | recDetail:2503 | LMF-04/DOC-09 | P2-C04 / P3-C10 | Explicit competence/employer/kind, unique candidate, allocations and coverage. CON-08 automation policy pending. |
| LMF-SRC-117 | recBox:2521 | LMF-04/DOC-09 | P2-C04 / P3-C10 | Explicit competence/employer/kind, unique candidate, allocations and coverage. CON-08 automation policy pending. |
| LMF-SRC-160 | chgLink:3138 | LMF-06 | P2-C05/C06 / P5 consumers | Reliability, freshness, source and change read model; no independent authority; precise historical formula/callback unverified. |
| LMF-SRC-217 | relBar:4075 | LMF-06 | P2-C05/C06 / P5 consumers | Reliability, freshness, source and change read model; no independent authority; precise historical formula/callback unverified. |
| LMF-SRC-218 | relBox:4080 | LMF-06 | P2-C05/C06 / P5 consumers | Reliability, freshness, source and change read model; no independent authority; precise historical formula/callback unverified. |
| LMF-SRC-219 | chgBox:4086 | LMF-06 | P2-C05/C06 / P5 consumers | Reliability, freshness, source and change read model; no independent authority; precise historical formula/callback unverified. |
| LMF-SRC-220 | obsTable:4098 | LMF-06 | P2-C05/C06 / P5 consumers | Reliability, freshness, source and change read model; no independent authority; precise historical formula/callback unverified. |
| LMF-SRC-221 | updForm:4104 | LMF-06 | P2-C05 | Observation revision, exact discrepancy pair and scoped time-bounded override; actor, policy, source lineage and concurrency. |
| LMF-SRC-222 | voceDetail:4113 | LMF-06/LMF-14 | P2-C05/C06 / P5 consumers | Reliability, freshness, source and change read model; no independent authority; precise historical formula/callback unverified. |
| LMF-SRC-224 | vFonti:4145 | LMF-06 | P2-C05/C06 / P5 consumers | Reliability, freshness, source and change read model; no independent authority; precise historical formula/callback unverified. |
| LMF-SRC-225 | lvLegend:4184 | LMF-06 | P2-C05/C06 / P5 consumers | Reliability, freshness, source and change read model; no independent authority; precise historical formula/callback unverified. |
| LMF-SRC-226 | voceEdit:4186 | LMF-06 | P2-C05 | Observation revision, exact discrepancy pair and scoped time-bounded override; actor, policy, source lineage and concurrency. |
| LMF-SRC-227 | fonteSubmit:4210 | LMF-06 | P2-C05 | Observation revision, exact discrepancy pair and scoped time-bounded override; actor, policy, source lineage and concurrency. |
| LMF-SRC-246 | writeObsFile:4353 | LMF-06 | P2-C01/C05 / P3-C01 / P5-C05 | Immutable source binding, owner/unit/revision validation, replay/conflict, no silent default or replacement. |
| LMF-SRC-247 | loadObsFile:4365 | LMF-06/BR-20 | P2-C01/C05 / P3-C01 / P5-C05 | Immutable source binding, owner/unit/revision validation, replay/conflict, no silent default or replacement. |

Adjacent dependencies: LMF-SRC-049 cleanImp, 054 mergeStmts, 055 movs, 057 monthStats, 076 salary, 077 salaryLate, 079 incomeCal, 082 docPeriod, 090 confirmBusta, 097 importBP, 098 importTR, 100 validateBusta, 101 importBusta, 126 payday; LMF-OBJ-004 alert producers and LMF-OBJ-010 confirmation/deletion callbacks. Preserve IDs and partial states; review exact boundaries before affected package acceptance. LMF-OBJ-010 prior notes describe historical replacement by employer/period and deletion by month alone; do not port destructive behavior, preserve immutable revisions and exact links. P2-C01/C04/C05 and P1/P3 owners as applicable. G-01/G-02 and CON-02/10/21 approvals override historical candidate policy; matching, due and coverage distinct. CON-08 split/partial automation/tolerance still requires owner input. P2 owner proposal at 428c4ed is not approval. Historical source tier weights/thresholds not approved merely because documented. No source-state promotion.
