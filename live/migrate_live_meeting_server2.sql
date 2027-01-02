-- Allow existing school_live_meetings records to use Server 2.
-- Apply to users_db after live/migrate_live_meetings.sql.

ALTER TABLE `school_live_meetings`
    MODIFY `provider` enum('livekit','zego','zoom','youtube','external') NOT NULL DEFAULT 'livekit';
