<?php

namespace Base\Services\Transport;

use Laminas\Mail\Message;
use Laminas\Mail\Transport\TransportInterface;
use Symfony\Component\Mailer\Transport\TransportInterface as MailerTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;


/**
 * Klasa do wysyłki maili. W Factory należy ustawić nazwę modelu do zapisu wysłanych wiadomości oraz metodę transportu, np. sendmail
 * Można również określić domyślny adres nadawcy w przypadku gdy nie zostanie przekazany w wiadomości.
 * Konfiguracja odbywa się w Factory, dlatego by skorzystać z wysyłki nie trzeba podawać za każdym razem dodatkowych parametrów.
 * 
 * Przykładowe użycie:
 * 
 * $mail = $this->getServiceManager()->get(\Base\Services\Transport\Mail::class);
 * 
 * $message = new \Laminas\Mail\Message();
 * $message->setBody('This is the text of the email.');
 * $message->setFrom('test@example.com', "Sender's name");
 * $message->addTo('test@example.com', 'Recipient name');
 * $message->setSubject('TestSubject');
 * 
 * $mail->send($message);
 * 
 * W przypadku maili np. z załącznikiem lub treścią HTML należy utworzyć osobny obiekt body:
 * 
 * $part = new \Laminas\Mime\Part($convert->convert($rowNote->body, ['id_user' => $row->id]));
 * $part->type = \Laminas\Mime\Mime::TYPE_HTML;
 * $part->charset = 'UTF-8';
 * 
 * $body = new \Laminas\Mime\Message();
 * $body->setParts([$part]);
 * 
 * $message = new \Laminas\Mail\Message();
 * $message->setBody($body);
 * ...
*/
class Mail
{
    use \Base\Traits\ServiceManagerTrait;
    
    const SENT_MESSAGE_OK = 'Wiadomość została wysłana';
    
    /**
     * @var TransportInterface|MailerTransport
     */
    protected $transport;

    protected $mailSentModelName;
    private ?MailArchive $archive = null;

    public function setArchive(MailArchive $archive): void
    {
        $this->archive = $archive;
    }
    
    protected $columnsMapping = [
        'id' => 'id',
        'subject' => 'subject',
        'body' => 'body',
        'is_sent' => 'is_sent',
        'sent_date' => 'sent_date',
        'email' => 'email',
        'sent_message' => 'sent_message',
        'sender_email' => 'sender_email',
        'is_error' => 'is_error',
        'created_at' => 'created_at',
        'created_by' => 'created_by',
    ];
    
    protected $defaultSender = [
        'email' => null,
        'name' => null,
    ];
    
    public function getTransport()
    {
        return $this->transport;
    }

    public function setTransport(TransportInterface $transport)
    {
        $this->transport = $transport;
    }

    public function setMailerTransport(MailerTransport $transport): void
    {
        $this->transport = $transport;
    }

    public function getMailSentModelName()
    {
        return $this->mailSentModelName;
    }

    public function setMailSentModelName($mailSentModelName)
    {
        $this->mailSentModelName = $mailSentModelName;
    }
    
    public function getDefaultSender()
    {
        return $this->defaultSender;
    }

    public function setDefaultSender($email, $name = null)
    {
        $this->defaultSender = [
            'email' => $email,
            'name' => $name,
        ];
    }
    
    public function getColumnsMapping()
    {
        return $this->columnsMapping;
    }

    /**
     * Ustaw mapowanie kolumn dla modelu, klucze to nazwy rozpoznawane przez klasę, natomiast wartości to docelowa nazwa w bazie danych
     * @param array $columnsMapping
     */
    public function setColumnsMapping(array $columnsMapping)
    {
        $columns = array_keys($this->columnsMapping);
        
        foreach ($columnsMapping as $columnName => $mappedColumn) {
            if (array_key_exists($columnName, $columns)) {
                $this->columnsMapping[$columnName] = $mappedColumn;
            }
        }
    }
    
    public function send(Message $message, $rowData = [])
    {
        $transport = $this->getTransport();
        
        if (!$transport instanceof TransportInterface) {
            throw new \Exception(sprintf("Transport class has to implement %s", TransportInterface::class));
        }
        
        if (!$message->getFrom()->count()) {
            // jeśli brak danych nadawcy to uzupełnienie domyślnymi przekazanymi do klasy Mail
            $defaultSender = $this->getDefaultSender();
            $message->setFrom($defaultSender['email'], $defaultSender['name']);
        }
        
        $this->deliver($message, $rowData, function () use ($message) {
            $recipients = [];
            foreach ($message->getTo() as $to) {
                $recipients[] = $to->getEmail();
            }
            $sender = null;
            foreach ($message->getFrom() as $from) {
                $sender = $from->getEmail() . ';';
            }
            return [
                'subject' => $message->getSubject(),
                'body' => $message->getBodyText(),
                'email' => implode(';', $recipients),
                'sender_email' => $sender,
            ];
        });
    }

    /** Send through Symfony Mailer using the same archive contract as send(). */
    public function sendEmail(Email $message, array $rowData = []): void
    {
        if (!$this->getTransport() instanceof MailerTransport) {
            throw new \LogicException('Symfony Mailer transport is required');
        }
        if (!$message->getFrom()) {
            $default = $this->getDefaultSender();
            $message->from(new Address($default['email'], $default['name'] ?? ''));
        }
        $this->deliver($message, $rowData, static function () use ($message) {
            $senders = $message->getFrom();
            return [
                'subject' => $message->getSubject(),
                'body' => $message->getBody()->bodyToString(),
                'email' => implode(';', array_map(static fn (Address $to) => $to->getAddress(), $message->getTo())),
                'sender_email' => end($senders)->getAddress() . ';',
            ];
        });
    }

    private function deliver(Message|Email $message, array $rowData, \Closure $archiveFields): void
    {
        $id = $rowData[$this->getMappedColumnName('id')] ?? null;
        if (empty($id)) {
            $fields = [];
            foreach ($archiveFields() as $column => $value) {
                $fields[$this->getMappedColumnName($column)] = $value;
            }
            $fields = array_merge($fields, $rowData);
            $id = $this->archive ? $this->archive->create($fields) : $this->createMailSentRow($fields);
        }
        $this->getTransport()->send($message);

        if ($this->archive) {
            $this->archive->markSent((int) $id, self::SENT_MESSAGE_OK);
            return;
        }

        // update danych wiersza po wysyłce maila
        $this->updateMailSentRow($id, [
            $this->getMappedColumnName('is_sent') => '1',
            $this->getMappedColumnName('sent_date') => new \Laminas\Db\Sql\Expression("NOW()"),
            $this->getMappedColumnName('sent_message') => self::SENT_MESSAGE_OK,
        ]);
    }
    
    /**
     * Pobierz obiekt modelu
     * @return \Base\Db\Table\AbstractModel
     * @throws \Exception
     */
    protected function getModel()
    {
        $modelName = $this->getMailSentModelName();
        
        if (empty($modelName)) {
            throw new \Exception("Model class name for sent mails cannot be empty");
        }
        
        $model = $this->getServiceManager()->get($modelName);
        
        if (!$model instanceof \Base\Db\Table\AbstractModel) {
            throw new \Exception(sprintf("Model %s has to extends %s class", $modelName, \Base\Db\Table\AbstractModel::class));
        }
        
        return $model;
    }
    
    /**
     * Pobierz nazwę kolumny z modelu docelowego
     * @param string $column
     * @return string
     */
    protected function getMappedColumnName($column)
    {
        $mapping = $this->getColumnsMapping();
        
        return $mapping[$column];
    }
    
    /**
     * Pobierz wiersz maila do wysyłki/wysłanego na podstawie jego id
     * @param integer $id
     * @return \Base\Db\Table\AbstractEntity
     */
    protected function getMailSentRow($id)
    {
        $model = $this->getModel();
        
        $select = $model->select()
                ->where([$this->getMappedColumnName('id') => $id]);
        
        $row = $model->fetchRow($select);
        
        return $row;
    }
    
    protected function createMailSentRow($data)
    {
        $model = $this->getModel();
        
        $entity = $model->getEntity();
        $entity->exchangeArray($data);
        
        $id = $model->createRow($entity);
        
        return $id;
    }
    
    public function updateMailSentRow($id, $data)
    {
        $row = $this->getMailSentRow($id);
        
        if (empty($row)) {
            throw new \Exception(sprintf("Wiersz o id %s nie istnieje", $id));
        }
        
        $model = $this->getModel();
        
        $model->update($data, [$this->getMappedColumnName('id') => $id]);
    }
}
