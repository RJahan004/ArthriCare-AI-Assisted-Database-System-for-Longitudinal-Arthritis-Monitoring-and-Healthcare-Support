-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 21, 2026 at 07:44 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `arthricare_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `affected_joint`
--

CREATE TABLE `affected_joint` (
  `affected_joint_id` int(10) UNSIGNED NOT NULL,
  `patient_id` int(10) UNSIGNED NOT NULL,
  `joint_id` int(10) UNSIGNED NOT NULL,
  `visit_id` int(10) UNSIGNED DEFAULT NULL,
  `recorded_date` date NOT NULL,
  `laterality` varchar(20) NOT NULL,
  `notes` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_interaction`
--

CREATE TABLE `ai_interaction` (
  `interaction_id` int(10) UNSIGNED NOT NULL,
  `patient_id` int(10) UNSIGNED NOT NULL,
  `model_id` int(10) UNSIGNED NOT NULL,
  `visit_id` int(10) UNSIGNED DEFAULT NULL,
  `interaction_date` datetime NOT NULL,
  `user_question` text NOT NULL,
  `ai_response` longtext NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_model`
--

CREATE TABLE `ai_model` (
  `model_id` int(10) UNSIGNED NOT NULL,
  `model_name` varchar(150) NOT NULL,
  `model_version` varchar(50) NOT NULL,
  `model_type` varchar(100) NOT NULL,
  `release_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `clinical_visit`
--

CREATE TABLE `clinical_visit` (
  `visit_id` int(10) UNSIGNED NOT NULL,
  `patient_id` int(10) UNSIGNED NOT NULL,
  `visit_date` date NOT NULL,
  `visit_type` varchar(50) NOT NULL,
  `patient_notes` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `data_source`
--

CREATE TABLE `data_source` (
  `data_source_id` int(10) UNSIGNED NOT NULL,
  `source_name` varchar(150) NOT NULL,
  `source_url` varchar(2048) NOT NULL,
  `source_type` varchar(100) NOT NULL,
  `description` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `disease`
--

CREATE TABLE `disease` (
  `disease_id` int(10) UNSIGNED NOT NULL,
  `disease_name` varchar(100) NOT NULL,
  `description` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `imaging_study`
--

CREATE TABLE `imaging_study` (
  `imaging_id` int(10) UNSIGNED NOT NULL,
  `patient_id` int(10) UNSIGNED NOT NULL,
  `visit_id` int(10) UNSIGNED DEFAULT NULL,
  `source_record_id` int(10) UNSIGNED DEFAULT NULL,
  `imaging_type` varchar(100) NOT NULL,
  `dicom_path` varchar(500) NOT NULL,
  `study_date` date NOT NULL,
  `laterality` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `joint`
--

CREATE TABLE `joint` (
  `joint_id` int(10) UNSIGNED NOT NULL,
  `joint_name` varchar(100) NOT NULL,
  `body_region` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `knee_alignment`
--

CREATE TABLE `knee_alignment` (
  `alignment_id` int(10) UNSIGNED NOT NULL,
  `imaging_id` int(10) UNSIGNED NOT NULL,
  `compartment` varchar(50) NOT NULL,
  `aTFA_r1` decimal(8,3) NOT NULL,
  `aTFA_r2` decimal(8,3) NOT NULL,
  `aTFA_mean` decimal(8,3) NOT NULL,
  `aMPTA_r1` decimal(8,3) NOT NULL,
  `aMPTA_r2` decimal(8,3) NOT NULL,
  `aMPTA_mean` decimal(8,3) NOT NULL,
  `JLCA_r1` decimal(8,3) NOT NULL,
  `JLCA_r2` decimal(8,3) NOT NULL,
  `JLCA_mean` decimal(8,3) NOT NULL,
  `aTFA_note` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `knowledge_article`
--

CREATE TABLE `knowledge_article` (
  `article_id` int(10) UNSIGNED NOT NULL,
  `source_record_id` int(10) UNSIGNED DEFAULT NULL,
  `question` text NOT NULL,
  `answer` longtext NOT NULL,
  `source` varchar(255) NOT NULL,
  `focus_area` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `medical_history`
--

CREATE TABLE `medical_history` (
  `history_id` int(10) UNSIGNED NOT NULL,
  `patient_id` int(10) UNSIGNED NOT NULL,
  `visit_id` int(10) UNSIGNED DEFAULT NULL,
  `history_type` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `recorded_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `medication`
--

CREATE TABLE `medication` (
  `medication_id` int(10) UNSIGNED NOT NULL,
  `medication_name` varchar(150) NOT NULL,
  `medication_type` varchar(100) NOT NULL,
  `description` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `medication_history`
--

CREATE TABLE `medication_history` (
  `medication_history_id` int(10) UNSIGNED NOT NULL,
  `patient_id` int(10) UNSIGNED NOT NULL,
  `medication_id` int(10) UNSIGNED NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `dosage` varchar(100) NOT NULL,
  `frequency` varchar(100) NOT NULL,
  `prescribed_by` varchar(150) NOT NULL,
  `status` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `monitoring_summary`
--

CREATE TABLE `monitoring_summary` (
  `summary_id` int(10) UNSIGNED NOT NULL,
  `patient_id` int(10) UNSIGNED NOT NULL,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `generated_at` datetime NOT NULL,
  `summary_text` longtext NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `patient`
--

CREATE TABLE `patient` (
  `patient_id` int(10) UNSIGNED NOT NULL,
  `nid` varchar(20) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `date_of_birth` date NOT NULL,
  `email` varchar(254) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `gender` varchar(30) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `patient_disease`
--

CREATE TABLE `patient_disease` (
  `patient_disease_id` int(10) UNSIGNED NOT NULL,
  `patient_id` int(10) UNSIGNED NOT NULL,
  `disease_id` int(10) UNSIGNED NOT NULL,
  `diagnosis_date` date NOT NULL,
  `disease_status` varchar(50) NOT NULL,
  `diagnosis_source` varchar(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `patient_location`
--

CREATE TABLE `patient_location` (
  `location_id` int(10) UNSIGNED NOT NULL,
  `patient_id` int(10) UNSIGNED NOT NULL,
  `address` varchar(255) NOT NULL,
  `sub_district` varchar(120) NOT NULL DEFAULT '',
  `district` varchar(100) NOT NULL,
  `country` varchar(100) NOT NULL DEFAULT 'Bangladesh',
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `patient_symptom`
--

CREATE TABLE `patient_symptom` (
  `patient_symptom_id` int(10) UNSIGNED NOT NULL,
  `patient_id` int(10) UNSIGNED NOT NULL,
  `symptom_id` int(10) UNSIGNED NOT NULL,
  `visit_id` int(10) UNSIGNED DEFAULT NULL,
  `recorded_date` date NOT NULL,
  `severity_level` int(11) NOT NULL,
  `notes` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `source_record`
--

CREATE TABLE `source_record` (
  `source_record_id` int(10) UNSIGNED NOT NULL,
  `data_source_id` int(10) UNSIGNED NOT NULL,
  `patient_id` int(10) UNSIGNED DEFAULT NULL,
  `external_record_id` varchar(150) NOT NULL,
  `record_type` varchar(100) NOT NULL,
  `raw_payload` longtext NOT NULL,
  `imported_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `support_recommendation`
--

CREATE TABLE `support_recommendation` (
  `recommendation_id` int(10) UNSIGNED NOT NULL,
  `interaction_id` int(10) UNSIGNED NOT NULL,
  `article_id` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `recommendation_text` longtext NOT NULL,
  `recommendation_type` varchar(100) NOT NULL,
  `physician_consultation_advised` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `symptom`
--

CREATE TABLE `symptom` (
  `symptom_id` int(10) UNSIGNED NOT NULL,
  `symptom_name` varchar(100) NOT NULL,
  `description` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `affected_joint`
--
ALTER TABLE `affected_joint`
  ADD PRIMARY KEY (`affected_joint_id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `joint_id` (`joint_id`),
  ADD KEY `visit_id` (`visit_id`);

--
-- Indexes for table `ai_interaction`
--
ALTER TABLE `ai_interaction`
  ADD PRIMARY KEY (`interaction_id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `model_id` (`model_id`),
  ADD KEY `visit_id` (`visit_id`);

--
-- Indexes for table `ai_model`
--
ALTER TABLE `ai_model`
  ADD PRIMARY KEY (`model_id`);

--
-- Indexes for table `clinical_visit`
--
ALTER TABLE `clinical_visit`
  ADD PRIMARY KEY (`visit_id`),
  ADD KEY `patient_id` (`patient_id`);

--
-- Indexes for table `data_source`
--
ALTER TABLE `data_source`
  ADD PRIMARY KEY (`data_source_id`);

--
-- Indexes for table `disease`
--
ALTER TABLE `disease`
  ADD PRIMARY KEY (`disease_id`);

--
-- Indexes for table `imaging_study`
--
ALTER TABLE `imaging_study`
  ADD PRIMARY KEY (`imaging_id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `visit_id` (`visit_id`),
  ADD KEY `source_record_id` (`source_record_id`);

--
-- Indexes for table `joint`
--
ALTER TABLE `joint`
  ADD PRIMARY KEY (`joint_id`);

--
-- Indexes for table `knee_alignment`
--
ALTER TABLE `knee_alignment`
  ADD PRIMARY KEY (`alignment_id`),
  ADD KEY `imaging_id` (`imaging_id`);

--
-- Indexes for table `knowledge_article`
--
ALTER TABLE `knowledge_article`
  ADD PRIMARY KEY (`article_id`),
  ADD KEY `source_record_id` (`source_record_id`);

--
-- Indexes for table `medical_history`
--
ALTER TABLE `medical_history`
  ADD PRIMARY KEY (`history_id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `visit_id` (`visit_id`);

--
-- Indexes for table `medication`
--
ALTER TABLE `medication`
  ADD PRIMARY KEY (`medication_id`),
  ADD UNIQUE KEY `medication_name` (`medication_name`);

--
-- Indexes for table `medication_history`
--
ALTER TABLE `medication_history`
  ADD PRIMARY KEY (`medication_history_id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `medication_id` (`medication_id`);

--
-- Indexes for table `monitoring_summary`
--
ALTER TABLE `monitoring_summary`
  ADD PRIMARY KEY (`summary_id`),
  ADD KEY `patient_id` (`patient_id`);

--
-- Indexes for table `patient`
--
ALTER TABLE `patient`
  ADD PRIMARY KEY (`patient_id`),
  ADD UNIQUE KEY `nid` (`nid`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `patient_disease`
--
ALTER TABLE `patient_disease`
  ADD PRIMARY KEY (`patient_disease_id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `disease_id` (`disease_id`);

--
-- Indexes for table `patient_location`
--
ALTER TABLE `patient_location`
  ADD PRIMARY KEY (`location_id`),
  ADD UNIQUE KEY `patient_id` (`patient_id`);

--
-- Indexes for table `patient_symptom`
--
ALTER TABLE `patient_symptom`
  ADD PRIMARY KEY (`patient_symptom_id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `symptom_id` (`symptom_id`),
  ADD KEY `visit_id` (`visit_id`);

--
-- Indexes for table `source_record`
--
ALTER TABLE `source_record`
  ADD PRIMARY KEY (`source_record_id`),
  ADD KEY `data_source_id` (`data_source_id`),
  ADD KEY `patient_id` (`patient_id`);

--
-- Indexes for table `support_recommendation`
--
ALTER TABLE `support_recommendation`
  ADD PRIMARY KEY (`recommendation_id`),
  ADD KEY `interaction_id` (`interaction_id`),
  ADD KEY `article_id` (`article_id`);

--
-- Indexes for table `symptom`
--
ALTER TABLE `symptom`
  ADD PRIMARY KEY (`symptom_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `affected_joint`
--
ALTER TABLE `affected_joint`
  MODIFY `affected_joint_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ai_interaction`
--
ALTER TABLE `ai_interaction`
  MODIFY `interaction_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ai_model`
--
ALTER TABLE `ai_model`
  MODIFY `model_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `clinical_visit`
--
ALTER TABLE `clinical_visit`
  MODIFY `visit_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `data_source`
--
ALTER TABLE `data_source`
  MODIFY `data_source_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `disease`
--
ALTER TABLE `disease`
  MODIFY `disease_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `imaging_study`
--
ALTER TABLE `imaging_study`
  MODIFY `imaging_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `joint`
--
ALTER TABLE `joint`
  MODIFY `joint_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `knee_alignment`
--
ALTER TABLE `knee_alignment`
  MODIFY `alignment_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `knowledge_article`
--
ALTER TABLE `knowledge_article`
  MODIFY `article_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `medical_history`
--
ALTER TABLE `medical_history`
  MODIFY `history_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `medication`
--
ALTER TABLE `medication`
  MODIFY `medication_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `medication_history`
--
ALTER TABLE `medication_history`
  MODIFY `medication_history_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `monitoring_summary`
--
ALTER TABLE `monitoring_summary`
  MODIFY `summary_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `patient`
--
ALTER TABLE `patient`
  MODIFY `patient_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `patient_disease`
--
ALTER TABLE `patient_disease`
  MODIFY `patient_disease_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `patient_location`
--
ALTER TABLE `patient_location`
  MODIFY `location_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `patient_symptom`
--
ALTER TABLE `patient_symptom`
  MODIFY `patient_symptom_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `source_record`
--
ALTER TABLE `source_record`
  MODIFY `source_record_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `support_recommendation`
--
ALTER TABLE `support_recommendation`
  MODIFY `recommendation_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `symptom`
--
ALTER TABLE `symptom`
  MODIFY `symptom_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `affected_joint`
--
ALTER TABLE `affected_joint`
  ADD CONSTRAINT `affected_joint_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patient` (`patient_id`),
  ADD CONSTRAINT `affected_joint_ibfk_2` FOREIGN KEY (`joint_id`) REFERENCES `joint` (`joint_id`),
  ADD CONSTRAINT `affected_joint_ibfk_3` FOREIGN KEY (`visit_id`) REFERENCES `clinical_visit` (`visit_id`);

--
-- Constraints for table `ai_interaction`
--
ALTER TABLE `ai_interaction`
  ADD CONSTRAINT `ai_interaction_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patient` (`patient_id`),
  ADD CONSTRAINT `ai_interaction_ibfk_2` FOREIGN KEY (`model_id`) REFERENCES `ai_model` (`model_id`),
  ADD CONSTRAINT `ai_interaction_ibfk_3` FOREIGN KEY (`visit_id`) REFERENCES `clinical_visit` (`visit_id`);

--
-- Constraints for table `clinical_visit`
--
ALTER TABLE `clinical_visit`
  ADD CONSTRAINT `clinical_visit_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patient` (`patient_id`);

--
-- Constraints for table `imaging_study`
--
ALTER TABLE `imaging_study`
  ADD CONSTRAINT `imaging_study_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patient` (`patient_id`),
  ADD CONSTRAINT `imaging_study_ibfk_2` FOREIGN KEY (`visit_id`) REFERENCES `clinical_visit` (`visit_id`),
  ADD CONSTRAINT `imaging_study_ibfk_3` FOREIGN KEY (`source_record_id`) REFERENCES `source_record` (`source_record_id`);

--
-- Constraints for table `knee_alignment`
--
ALTER TABLE `knee_alignment`
  ADD CONSTRAINT `knee_alignment_ibfk_1` FOREIGN KEY (`imaging_id`) REFERENCES `imaging_study` (`imaging_id`);

--
-- Constraints for table `knowledge_article`
--
ALTER TABLE `knowledge_article`
  ADD CONSTRAINT `knowledge_article_ibfk_1` FOREIGN KEY (`source_record_id`) REFERENCES `source_record` (`source_record_id`);

--
-- Constraints for table `medical_history`
--
ALTER TABLE `medical_history`
  ADD CONSTRAINT `medical_history_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patient` (`patient_id`),
  ADD CONSTRAINT `medical_history_ibfk_2` FOREIGN KEY (`visit_id`) REFERENCES `clinical_visit` (`visit_id`);

--
-- Constraints for table `medication_history`
--
ALTER TABLE `medication_history`
  ADD CONSTRAINT `medication_history_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patient` (`patient_id`),
  ADD CONSTRAINT `medication_history_ibfk_2` FOREIGN KEY (`medication_id`) REFERENCES `medication` (`medication_id`);

--
-- Constraints for table `monitoring_summary`
--
ALTER TABLE `monitoring_summary`
  ADD CONSTRAINT `monitoring_summary_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patient` (`patient_id`);

--
-- Constraints for table `patient_disease`
--
ALTER TABLE `patient_disease`
  ADD CONSTRAINT `patient_disease_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patient` (`patient_id`),
  ADD CONSTRAINT `patient_disease_ibfk_2` FOREIGN KEY (`disease_id`) REFERENCES `disease` (`disease_id`);

--
-- Constraints for table `patient_location`
--
ALTER TABLE `patient_location`
  ADD CONSTRAINT `patient_location_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patient` (`patient_id`);

--
-- Constraints for table `patient_symptom`
--
ALTER TABLE `patient_symptom`
  ADD CONSTRAINT `patient_symptom_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patient` (`patient_id`),
  ADD CONSTRAINT `patient_symptom_ibfk_2` FOREIGN KEY (`symptom_id`) REFERENCES `symptom` (`symptom_id`),
  ADD CONSTRAINT `patient_symptom_ibfk_3` FOREIGN KEY (`visit_id`) REFERENCES `clinical_visit` (`visit_id`);

--
-- Constraints for table `source_record`
--
ALTER TABLE `source_record`
  ADD CONSTRAINT `source_record_ibfk_1` FOREIGN KEY (`data_source_id`) REFERENCES `data_source` (`data_source_id`),
  ADD CONSTRAINT `source_record_ibfk_2` FOREIGN KEY (`patient_id`) REFERENCES `patient` (`patient_id`);

--
-- Constraints for table `support_recommendation`
--
ALTER TABLE `support_recommendation`
  ADD CONSTRAINT `support_recommendation_ibfk_1` FOREIGN KEY (`interaction_id`) REFERENCES `ai_interaction` (`interaction_id`),
  ADD CONSTRAINT `support_recommendation_ibfk_2` FOREIGN KEY (`article_id`) REFERENCES `knowledge_article` (`article_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
