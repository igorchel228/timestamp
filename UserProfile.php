<?php

class Survey {
    private $id;
    private $title;
    private $questions;
    private $responses;
    
    public function __construct($id, $title) {
        $this->id = $id;
        $this->title = $title;
        $this->questions = [];
        $this->responses = [];
    }
    
    public function addQuestion($question, $options) {
        $this->questions[] = [
            'question' => $question,
            'options' => $options
        ];
    }
    
    public function addResponse($answers) {
        $this->responses[] = [
            'answers' => $answers,
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }
    
    public function getResults() {
        $results = [];
        foreach ($this->questions as $index => $question) {
            $results[$index] = [
                'question' => $question['question'],
                'votes' => array_fill_keys($question['options'], 0)
            ];
        }
        
        foreach ($this->responses as $response) {
            foreach ($response['answers'] as $qIndex => $answer) {
                if (isset($results[$qIndex]['votes'][$answer])) {
                    $results[$qIndex]['votes'][$answer]++;
                }
            }
        }
        
        return $results;
    }
    
    public function toArray() {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'questions' => $this->questions,
            'responses' => $this->responses
        ];
    }
    
    public static function fromArray($data) {
        $survey = new self($data['id'], $data['title']);
        $survey->questions = $data['questions'];
        $survey->responses = $data['responses'];
        return $survey;
    }
    
    public function getId() {
        return $this->id;
    }
    
    public function getTitle() {
        return $this->title;
    }
    
    public function getQuestions() {
        return $this->questions;
    }
    
    public function getResponseCount() {
        return count($this->responses);
    }
}

class SurveyManager {
    private $surveys;
    private $filename;
    
    public function __construct($filename = 'surveys.json') {
        $this->filename = $filename;
        $this->surveys = $this->loadSurveys();
    }
    
    private function loadSurveys() {
        if (file_exists($this->filename)) {
            $data = json_decode(file_get_contents($this->filename), true);
            $surveys = [];
            foreach ($data as $surveyData) {
                $surveys[] = Survey::fromArray($surveyData);
            }
            return $surveys;
        }
        return [];
    }
    
    private function saveSurveys() {
        $data = [];
        foreach ($this->surveys as $survey) {
            $data[] = $survey->toArray();
        }
        file_put_contents($this->filename, json_encode($data, JSON_PRETTY_PRINT));
    }
    
    public function createSurvey($title) {
        $id = count($this->surveys) + 1;
        $survey = new Survey($id, $title);
        $this->surveys[] = $survey;
        $this->saveSurveys();
        return $survey;
    }
    
    public function getSurvey($id) {
        foreach ($this->surveys as $survey) {
            if ($survey->getId() == $id) {
                return $survey;
            }
        }
        return null;
    }
    
    public function listSurveys() {
        return $this->surveys;
    }
    
    public function deleteSurvey($id) {
        $this->surveys = array_filter($this->surveys, function($s) use ($id) {
            return $s->getId() != $id;
        });
        $this->surveys = array_values($this->surveys);
        $this->saveSurveys();
    }
    
    public function submitResponse($surveyId, $answers) {
        $survey = $this->getSurvey($surveyId);
        if ($survey) {
            $survey->addResponse($answers);
            $this->saveSurveys();
            return true;
        }
        return false;
    }
}

function readLine($prompt) {
    echo $prompt;
    return trim(fgets(STDIN));
}

function main() {
    $manager = new SurveyManager();
    
    while (true) {
        echo "\n=== Survey System ===\n";
        echo "1. Create Survey\n";
        echo "2. Add Question to Survey\n";
        echo "3. Take Survey\n";
        echo "4. View Results\n";
        echo "5. List Surveys\n";
        echo "6. Delete Survey\n";
        echo "7. Exit\n";
        
        $choice = readLine("\nEnter choice: ");
        
        switch ($choice) {
            case '1':
                $title = readLine("Survey title: ");
                $survey = $manager->createSurvey($title);
                echo "Survey created with ID: " . $survey->getId() . "\n";
                break;
                
            case '2':
                $id = (int)readLine("Survey ID: ");
                $survey = $manager->getSurvey($id);
                if ($survey) {
                    $question = readLine("Question: ");
                    echo "Enter options (comma separated): ";
                    $optionsStr = trim(fgets(STDIN));
                    $options = array_map('trim', explode(',', $optionsStr));
                    $survey->addQuestion($question, $options);
                    $manager->saveSurveys();
                    echo "Question added\n";
                } else {
                    echo "Survey not found\n";
                }
                break;
                
            case '3':
                $id = (int)readLine("Survey ID: ");
                $survey = $manager->getSurvey($id);
                if ($survey) {
                    echo "\n" . $survey->getTitle() . "\n";
                    $answers = [];
                    foreach ($survey->getQuestions() as $index => $q) {
                        echo "\nQ" . ($index + 1) . ": " . $q['question'] . "\n";
                        foreach ($q['options'] as $optIndex => $option) {
                            echo ($optIndex + 1) . ". " . $option . "\n";
                        }
                        $answerIndex = (int)readLine("Your answer: ") - 1;
                        if (isset($q['options'][$answerIndex])) {
                            $answers[] = $q['options'][$answerIndex];
                        }
                    }
                    $manager->submitResponse($id, $answers);
                    echo "\nResponse submitted\n";
                } else {
                    echo "Survey not found\n";
                }
                break;
                
            case '4':
                $id = (int)readLine("Survey ID: ");
                $survey = $manager->getSurvey($id);
                if ($survey) {
                    echo "\n" . $survey->getTitle() . "\n";
                    echo "Total responses: " . $survey->getResponseCount() . "\n\n";
                    $results = $survey->getResults();
                    foreach ($results as $index => $result) {
                        echo "Q" . ($index + 1) . ": " . $result['question'] . "\n";
                        foreach ($result['votes'] as $option => $count) {
                            $percentage = $survey->getResponseCount() > 0 
                                ? round(($count / $survey->getResponseCount()) * 100, 1) 
                                : 0;
                            echo "  " . $option . ": " . $count . " (" . $percentage . "%)\n";
                        }
                        echo "\n";
                    }
                } else {
                    echo "Survey not found\n";
                }
                break;
                
            case '5':
                $surveys = $manager->listSurveys();
                if (empty($surveys)) {
                    echo "No surveys found\n";
                } else {
                    foreach ($surveys as $survey) {
                        echo $survey->getId() . ". " . $survey->getTitle() . 
                             " (" . $survey->getResponseCount() . " responses)\n";
                    }
                }
                break;
                
            case '6':
                $id = (int)readLine("Survey ID to delete: ");
                $manager->deleteSurvey($id);
                echo "Survey deleted\n";
                break;
                
            case '7':
                exit(0);
                
            default:
                echo "Invalid choice\n";
        }
    }
}

main();
