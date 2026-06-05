package services.reclamation;

import services.FileStorageService;

import javax.sound.sampled.*;
import java.io.File;
import java.io.IOException;
import java.nio.file.Files;
import java.nio.file.Path;

public class AudioRecorderService {
    private TargetDataLine targetDataLine;
    private final AudioFileFormat.Type fileType = AudioFileFormat.Type.WAVE;
    private File audioFile;
    private Thread recordingThread;
    private volatile boolean recording = false;

    public AudioRecorderService() {
        try {
            Path uploadsDir = FileStorageService.getStorageRootPath();
            Files.createDirectories(uploadsDir);
            audioFile = uploadsDir.resolve("temp_audio.wav").toFile();
        } catch (Exception e) {
            e.printStackTrace();
        }
    }

    public synchronized void startRecording() throws LineUnavailableException {
        if (recording) {
            return;
        }

        AudioFormat format = getAudioFormat();
        DataLine.Info info = new DataLine.Info(TargetDataLine.class, format);

        if (!AudioSystem.isLineSupported(info)) {
            throw new LineUnavailableException("Microphone non supporté sur ce format.");
        }

        audioFile = FileStorageService.getStorageRootPath()
                .resolve("temp_audio_" + System.currentTimeMillis() + ".wav")
                .toFile();
        targetDataLine = (TargetDataLine) AudioSystem.getLine(info);
        targetDataLine.open(format);
        targetDataLine.start();
        recording = true;

        recordingThread = new Thread(() -> {
            try {
                AudioInputStream audioStream = new AudioInputStream(targetDataLine);
                AudioSystem.write(audioStream, fileType, audioFile);
            } catch (IOException e) {
                e.printStackTrace();
            }
        }, "audio-recorder-thread");
        recordingThread.setDaemon(true);
        recordingThread.start();
    }

    public synchronized void stopRecording() {
        if (!recording) {
            return;
        }

        if (targetDataLine != null) {
            targetDataLine.stop();
            targetDataLine.close();
        }
        if (recordingThread != null && recordingThread.isAlive()) {
            try {
                recordingThread.join(5000);
            } catch (InterruptedException e) {
                Thread.currentThread().interrupt();
            }
        }
        recording = false;
    }

    public File getAudioFile() {
        return audioFile;
    }

    public boolean isRecording() {
        return recording;
    }

    private AudioFormat getAudioFormat() {
        float sampleRate = 16000;
        int sampleSizeInBits = 16;
        int channels = 1;
        boolean signed = true;
        boolean bigEndian = false;
        return new AudioFormat(sampleRate, sampleSizeInBits, channels, signed, bigEndian);
    }
}
