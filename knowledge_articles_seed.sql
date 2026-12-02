
USE arthricare_db;

-- 1. Osteoarthritis overview
INSERT INTO KNOWLEDGE_ARTICLE
(question, answer, source, focus_area)
SELECT
'What is osteoarthritis?',
'Osteoarthritis (OA) is a joint condition that affects the whole joint, including surrounding tissues. It commonly affects the knees, hips, spine and hands. Common symptoms include joint pain, stiffness, swelling and difficulty moving. Symptoms and their effects can vary between individuals. A healthcare professional should assess personal symptoms and provide appropriate guidance.',
'World Health Organization - https://www.who.int/news-room/fact-sheets/detail/osteoarthritis',
'OA overview'
WHERE NOT EXISTS (
    SELECT 1 FROM KNOWLEDGE_ARTICLE
    WHERE question = 'What is osteoarthritis?'
);

-- 2. Osteoarthritis non-pharmacological support
INSERT INTO KNOWLEDGE_ARTICLE
(question, answer, source, focus_area)
SELECT
'What non-pharmacological support may help with osteoarthritis?',
'Non-pharmacological support for osteoarthritis may include an individually suitable physical activity programme, therapeutic exercises, education and support for everyday activities. Exercise may help improve muscle strength, mobility and physical function. The appropriate activities depend on the individual. A healthcare professional can help develop a suitable plan. Do not treat this information as an individualized exercise prescription.',
'World Health Organization - https://www.who.int/news-room/fact-sheets/detail/osteoarthritis; NICE NG226 - https://www.nice.org.uk/guidance/ng226/chapter/Recommendations',
'OA lifestyle support'
WHERE NOT EXISTS (
    SELECT 1 FROM KNOWLEDGE_ARTICLE
    WHERE question = 'What non-pharmacological support may help with osteoarthritis?'
);

-- 3. Rheumatoid arthritis overview
INSERT INTO KNOWLEDGE_ARTICLE
(question, answer, source, focus_area)
SELECT
'What is rheumatoid arthritis?',
'Rheumatoid arthritis (RA) is a chronic inflammatory autoimmune disease. It commonly affects joints such as the hands, wrists and feet, although other joints and body systems may also be affected. Symptoms can include joint pain, stiffness, tenderness, warmth and swelling. Fatigue may also occur. Early medical assessment and ongoing professional care are important.',
'World Health Organization - https://www.who.int/news-room/fact-sheets/detail/rheumatoid-arthritis',
'RA overview'
WHERE NOT EXISTS (
    SELECT 1 FROM KNOWLEDGE_ARTICLE
    WHERE question = 'What is rheumatoid arthritis?'
);

-- 4. Rheumatoid arthritis non-pharmacological support
INSERT INTO KNOWLEDGE_ARTICLE
(question, answer, source, focus_area)
SELECT
'What non-pharmacological support may help people with rheumatoid arthritis?',
'Support for people living with rheumatoid arthritis may include education, rehabilitation, appropriate physical activity, joint-protection strategies and assistance with daily activities. A rehabilitation professional can help identify suitable ways to maintain mobility and function. The type and level of activity should be adapted to the individual. These approaches complement, but do not replace, medical care.',
'World Health Organization - https://www.who.int/news-room/fact-sheets/detail/rheumatoid-arthritis',
'RA lifestyle support'
WHERE NOT EXISTS (
    SELECT 1 FROM KNOWLEDGE_ARTICLE
    WHERE question = 'What non-pharmacological support may help people with rheumatoid arthritis?'
);

-- 5. Importance of symptom monitoring
INSERT INTO KNOWLEDGE_ARTICLE
(question, answer, source, focus_area)
SELECT
'Why should arthritis symptoms be monitored over time?',
'Recording symptoms over time can help patients maintain an organized history of changes in pain, stiffness, swelling, affected joints and daily functioning. A chronological record may help a patient explain changes during a healthcare appointment. Symptom records alone cannot establish a diagnosis or determine whether a disease is progressing. A qualified healthcare professional should interpret relevant changes.',
'World Health Organization - https://www.who.int/news-room/fact-sheets/detail/osteoarthritis; https://www.who.int/news-room/fact-sheets/detail/rheumatoid-arthritis',
'Longitudinal monitoring'
WHERE NOT EXISTS (
    SELECT 1 FROM KNOWLEDGE_ARTICLE
    WHERE question = 'Why should arthritis symptoms be monitored over time?'
);

-- 6. When to consult a physician
INSERT INTO KNOWLEDGE_ARTICLE
(question, answer, source, focus_area)
SELECT
'When should someone with arthritis contact a healthcare professional?',
'People living with arthritis should discuss new, persistent or worsening symptoms and concerns about daily activities with a qualified healthcare professional. Questions about medication, possible side effects, treatment changes or new symptoms should also be discussed with a physician. Do not start, stop or change prescribed medication based only on information from this application.',
'World Health Organization - https://www.who.int/news-room/fact-sheets/detail/osteoarthritis; https://www.who.int/news-room/fact-sheets/detail/rheumatoid-arthritis',
'Physician consultation'
WHERE NOT EXISTS (
    SELECT 1 FROM KNOWLEDGE_ARTICLE
    WHERE question = 'When should someone with arthritis contact a healthcare professional?'
);

-- Verify inserted educational articles
SELECT
    article_id,
    question,
    source,
    focus_area
FROM KNOWLEDGE_ARTICLE
ORDER BY article_id;
